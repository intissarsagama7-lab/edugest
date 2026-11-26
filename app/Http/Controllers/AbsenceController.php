<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\Affectation;
use App\Models\Classe;
use App\Models\Creneau;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AbsenceController extends Controller
{
    /** Liste : parent = ses enfants ; admin/directeur/enseignant = ses classes */
    public function index(Request $request)
    {
        $user  = $request->user();
        $annee = $user->ecole->annee_scolaire_courante;

        if ($user->hasRole('parent')) {
            $absences = Absence::with(['eleve', 'creneau.matiere'])
                ->whereIn('eleve_id', $user->enfants()->pluck('eleves.id'))
                ->where('annee_scolaire', $annee)
                ->orderByDesc('date_abs')
                ->get();

            return view('absences.parent', compact('absences'));
        }

        $classes   = $this->classesAccessibles($user);
        $classeIds = $request->classe_id ? [$request->classe_id] : $classes->pluck('id')->all();

        $base = Absence::query()
            ->where('annee_scolaire', $annee)
            ->whereHas('eleve', fn ($q) => $q->whereIn('classe_id', $classeIds));

        $absences = (clone $base)
            ->with(['eleve.classe', 'creneau.matiere'])
            ->when($request->filled('justifiee'), fn ($q) => $q->where('justifiee', (bool) $request->justifiee))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->orderByDesc('date_abs')
            ->paginate(25)->withQueryString();

        $stats = [
            'absences'       => (clone $base)->where('type', 'absence')->count(),
            'justifiees'     => (clone $base)->where('type', 'absence')->where('justifiee', true)->count(),
            'non_justifiees' => (clone $base)->where('type', 'absence')->where('justifiee', false)->count(),
            'retards'        => (clone $base)->where('type', 'retard')->count(),
        ];

        // Élèves avec absences répétées (>= 3 non justifiées)
        $repetitifs = (clone $base)
            ->select('eleve_id', DB::raw('COUNT(*) as nb'))
            ->where('type', 'absence')->where('justifiee', false)
            ->groupBy('eleve_id')
            ->havingRaw('COUNT(*) >= 3')
            ->orderByDesc('nb')
            ->with('eleve.classe')
            ->get();

        return view('absences.index', compact('absences', 'classes', 'stats', 'repetitifs'));
    }

    /** Feuille d'appel : classe + date + créneau */
    public function appel(Request $request)
    {
        $user    = $request->user();
        $classes = $this->classesAccessibles($user);
        $classe  = $classes->firstWhere('id', $request->classe_id) ?? $classes->first();
        $date    = $request->date ?? now()->toDateString();
        $jour    = Carbon::parse($date)->dayOfWeekIso; // 1 = lundi ... 7 = dimanche

        $creneaux = $classe
            ? Creneau::with('matiere')
                ->where('classe_id', $classe->id)->where('jour', $jour)
                ->when($user->hasRole('enseignant'), fn ($q) => $q->where('enseignant_id', $user->enseignant?->id ?? 0))
                ->orderBy('heure_debut')->get()
            : collect();

        $creneauId = $request->filled('creneau_id') ? (int) $request->creneau_id : $creneaux->first()?->id;

        $eleves = $classe ? $classe->eleves()->where('statut', 'actif')->orderBy('nom')->orderBy('prenom')->get() : collect();

        $existantes = Absence::whereDate('date_abs', $date)
            ->where('creneau_id', $creneauId)
            ->whereIn('eleve_id', $eleves->pluck('id'))
            ->get()->keyBy('eleve_id');

        return view('absences.appel', compact('classes', 'classe', 'date', 'creneaux', 'creneauId', 'eleves', 'existantes'));
    }

    /** Enregistrement de l'appel */
    public function saveAppel(Request $request)
    {
        $user    = $request->user();
        $classes = $this->classesAccessibles($user);

        $request->validate([
            'classe_id'  => ['required', Rule::in($classes->pluck('id')->all())],
            'date'       => ['required', 'date', 'before_or_equal:today'],
            'creneau_id' => ['nullable', Rule::exists('creneaux', 'id')->where('classe_id', $request->classe_id)],
            'statuts'    => ['array'],
            'statuts.*'  => [Rule::in(['present', 'absence', 'retard'])],
        ], [
            'classe_id.in'         => "Vous n'intervenez pas dans cette classe.",
            'date.before_or_equal' => "On ne peut pas faire l'appel d'une date future.",
        ]);

        $classe    = Classe::findOrFail($request->classe_id);
        $elevesIds = $classe->eleves()->where('statut', 'actif')->pluck('id')->all();
        $annee     = $user->ecole->annee_scolaire_courante;
        $nouvelles = 0;

        DB::transaction(function () use ($request, $elevesIds, $annee, $user, &$nouvelles) {
            foreach ($request->input('statuts', []) as $eleveId => $statut) {
                if (! in_array((int) $eleveId, $elevesIds)) {
                    continue;
                }

                $existante = Absence::whereDate('date_abs', $request->date)
                    ->where('creneau_id', $request->creneau_id)
                    ->where('eleve_id', $eleveId)
                    ->first();

                if ($statut === 'present') {
                    $existante?->forceDelete();
                    continue;
                }

                if ($existante) {
                    $existante->update(['type' => $statut]);
                    continue;
                }

                $absence = Absence::create([
                    'eleve_id'       => $eleveId,
                    'creneau_id'     => $request->creneau_id,
                    'date_abs'       => $request->date,
                    'type'           => $statut,
                    'justifiee'      => false,
                    'annee_scolaire' => $annee,
                ]);
                $nouvelles++;

                $this->notifierParents($user, $absence);
            }
        });

        return redirect()->route('absences.appel', $request->only('classe_id', 'date', 'creneau_id'))
            ->with('success', "Appel enregistré. {$nouvelles} nouvelle(s) absence(s)/retard(s) — parents notifiés.");
    }

    /** Justification par le parent (ou l'administration) */
    public function justifier(Request $request, Absence $absence)
    {
        $user = $request->user();

        $ok = $user->hasRole('admin', 'directeur')
            || ($user->hasRole('parent') && $user->enfants()->where('eleves.id', $absence->eleve_id)->exists());
        abort_unless($ok, 403);

        $data = $request->validate(
            ['motif' => ['required', 'string', 'max:255']],
            ['motif.required' => 'Indiquez le motif de l\'absence.']
        );

        $absence->update(['justifiee' => true, 'motif' => $data['motif']]);

        return back()->with('success', 'Absence justifiée.');
    }

    public function destroy(Absence $absence)
    {
        $absence->forceDelete();

        return back()->with('success', 'Absence supprimée.');
    }

    // ------------------------------------------------------------------

    /** Classes accessibles : toutes (admin/directeur) ou celles de l'enseignant */
    private function classesAccessibles(User $user): Collection
    {
        $q = Classe::where('annee_scolaire', $user->ecole->annee_scolaire_courante)->orderBy('niveau')->orderBy('section');

        if ($user->hasRole('enseignant')) {
            $ensId = $user->enseignant?->id ?? 0;
            $ids = Affectation::where('enseignant_id', $ensId)->pluck('classe_id')
                ->merge(Classe::where('titulaire_id', $ensId)->pluck('id'))->unique();
            $q->whereIn('id', $ids);
        }

        return $q->get();
    }

    /** Message automatique au(x) parent(s) pour une nouvelle absence ou un retard */
    private function notifierParents(User $auteur, Absence $absence): void
    {
        $eleve = $absence->eleve()->with('parents')->first();
        if ($eleve->parents->isEmpty()) {
            return;
        }

        $absence->load('creneau.matiere');
        $quand = Carbon::parse($absence->date_abs)->format('d/m/Y')
            . ($absence->creneau ? ' (' . substr($absence->creneau->heure_debut, 0, 5) . '–' . substr($absence->creneau->heure_fin, 0, 5) . ', ' . $absence->creneau->matiere->nom . ')' : '');
        $quoi = $absence->type === 'retard' ? 'un retard' : 'une absence';

        $message = Message::create([
            'sender_id' => $auteur->id,
            'eleve_id'  => $eleve->id,
            'objet'     => ($absence->type === 'retard' ? 'Retard' : 'Absence') . " — {$eleve->prenom} {$eleve->nom}",
            'corps'     => "Bonjour,\n\nNous vous informons que {$eleve->prenom} {$eleve->nom} a été noté(e) avec {$quoi} le {$quand}.\n\n"
                . "Vous pouvez justifier cette absence depuis votre espace parent (menu Absences).\n\nCordialement,\nL'équipe pédagogique",
            'categorie' => 'systeme',
            'statut'    => 'envoye',
            'sent_at'   => now(),
        ]);

        foreach ($eleve->parents as $parent) {
            MessageRecipient::create(['message_id' => $message->id, 'user_id' => $parent->id]);
        }
    }
}