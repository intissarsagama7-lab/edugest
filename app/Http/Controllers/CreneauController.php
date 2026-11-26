<?php

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\Classe;
use App\Models\Creneau;
use App\Models\Enseignant;
use App\Models\Salle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CreneauController extends Controller
{
    public const JOURS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi'];

    /** Vue semaine selon le rôle */
    public function index(Request $request)
    {
        $user  = $request->user();
        $annee = $user->ecole->annee_scolaire_courante;

        $classes     = collect();
        $enseignants = collect();
        $titre       = '';
        $query       = Creneau::with(['classe', 'matiere', 'enseignant.user', 'salle'])->where('annee_scolaire', $annee);

        if ($user->hasRole('enseignant')) {
            $query->where('enseignant_id', $user->enseignant?->id ?? 0);
            $titre = 'Mon emploi du temps';
        } elseif ($user->hasRole('eleve')) {
            $query->where('classe_id', $user->eleve?->classe_id ?? 0);
            $titre = 'Emploi du temps de ma classe';
        } elseif ($user->hasRole('parent')) {
            $classes = Classe::whereIn('id', $user->enfants()->pluck('eleves.classe_id')->filter())->get();
            $classeId = $request->classe_id ?? $classes->first()?->id ?? 0;
            $query->where('classe_id', $classeId);
            $titre = 'Classe ' . optional($classes->firstWhere('id', $classeId), fn ($c) => "$c->niveau $c->section");
        } else {
            // admin, directeur, comptable : filtre par classe OU par enseignant
            $classes     = Classe::where('annee_scolaire', $annee)->orderBy('niveau')->orderBy('section')->get();
            $enseignants = Enseignant::with('user')->get()->sortBy('user.name');

            if ($request->enseignant_id) {
                $query->where('enseignant_id', $request->enseignant_id);
                $titre = 'Enseignant : ' . optional($enseignants->firstWhere('id', $request->enseignant_id))->user?->name;
            } else {
                $classeId = $request->classe_id ?? $classes->first()?->id ?? 0;
                $query->where('classe_id', $classeId);
                $titre = 'Classe ' . optional($classes->firstWhere('id', $classeId), fn ($c) => "$c->niveau $c->section");
            }
        }

        $creneaux = $query->orderBy('heure_debut')->get()->groupBy('jour');
        $totalHeures = $query->get()->sum(fn ($c) => $this->duree($c->heure_debut, $c->heure_fin));

        return view('creneaux.index', [
            'creneaux'    => $creneaux,
            'jours'       => self::JOURS,
            'classes'     => $classes,
            'enseignants' => $enseignants,
            'titre'       => $titre,
            'totalHeures' => $totalHeures,
            'peutGerer'   => $user->hasRole('admin', 'directeur'),
        ]);
    }

    public function create(Request $request)
    {
        return view('creneaux.form', $this->formData($request, new Creneau([
            'jour' => 1, 'heure_debut' => '08:00', 'heure_fin' => '09:00',
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Creneau::create($data);

        return redirect()->route('creneaux.index', ['classe_id' => $data['classe_id']])
            ->with('success', 'Créneau ajouté à l\'emploi du temps.');
    }

    public function edit(Request $request, Creneau $creneau)
    {
        return view('creneaux.form', $this->formData($request, $creneau));
    }

    public function update(Request $request, Creneau $creneau)
    {
        $data = $this->validated($request, $creneau);
        $creneau->update($data);

        return redirect()->route('creneaux.index', ['classe_id' => $data['classe_id']])
            ->with('success', 'Créneau modifié.');
    }

    /** Suppression contrôlée : interdite si des absences y sont rattachées */
    public function destroy(Creneau $creneau)
    {
        if (\App\Models\Absence::where('creneau_id', $creneau->id)->exists()) {
            return back()->with('error', 'Impossible de supprimer : des absences sont enregistrées sur ce créneau.');
        }

        $classeId = $creneau->classe_id;
        $creneau->forceDelete();

        return redirect()->route('creneaux.index', ['classe_id' => $classeId])->with('success', 'Créneau supprimé.');
    }

    // ------------------------------------------------------------------

    private function formData(Request $request, Creneau $creneau): array
    {
        $annee = $request->user()->ecole->annee_scolaire_courante;

        // Affectation actuelle du créneau (pour pré-sélection en modification)
        $affectationId = $creneau->exists
            ? Affectation::where('classe_id', $creneau->classe_id)
                ->where('matiere_id', $creneau->matiere_id)
                ->where('enseignant_id', $creneau->enseignant_id)->value('id')
            : null;

        return [
            'creneau'       => $creneau,
            'affectationId' => $affectationId,
            'affectations'  => Affectation::with(['classe', 'matiere', 'enseignant.user'])
                ->where('annee_scolaire', $annee)->get()
                ->sortBy(fn ($a) => $a->classe->niveau . $a->classe->section . $a->matiere->nom),
            'salles'        => Salle::where('disponible', true)->orderBy('nom')->get(),
            'jours'         => self::JOURS,
        ];
    }

    /** Validation + détection des conflits enseignant / salle / classe */
    private function validated(Request $request, ?Creneau $creneau = null): array
    {
        $ecoleId = $request->user()->ecole_id;

        $request->validate([
            'affectation_id' => ['required', Rule::exists('affectations', 'id')->where('ecole_id', $ecoleId)],
            'salle_id'       => ['nullable', Rule::exists('salles', 'id')->where('ecole_id', $ecoleId)->where('disponible', true)],
            'jour'           => ['required', 'integer', 'between:1,6'],
            'heure_debut'    => ['required', 'date_format:H:i'],
            'heure_fin'      => ['required', 'date_format:H:i', 'after:heure_debut'],
        ], [
            'affectation_id.required' => 'Choisissez la classe / matière / enseignant.',
            'salle_id.exists'         => 'Salle invalide ou indisponible.',
            'heure_fin.after'         => "L'heure de fin doit être après l'heure de début.",
        ]);

        $aff   = Affectation::with(['classe', 'enseignant.user'])->findOrFail($request->affectation_id);
        $debut = $request->heure_debut;
        $fin   = $request->heure_fin;

        // Créneaux du même jour qui se chevauchent : debut < fin_autre ET fin > debut_autre
        $chevauchants = Creneau::with(['classe', 'matiere', 'enseignant.user', 'salle'])
            ->where('annee_scolaire', $aff->annee_scolaire)
            ->where('jour', $request->jour)
            ->where('heure_debut', '<', $fin)
            ->where('heure_fin', '>', $debut)
            ->when($creneau, fn ($q) => $q->where('id', '!=', $creneau->id))
            ->get();

        $conflits = [];
        foreach ($chevauchants as $c) {
            $plage = substr($c->heure_debut, 0, 5) . '–' . substr($c->heure_fin, 0, 5);
            if ($c->enseignant_id === $aff->enseignant_id) {
                $conflits[] = "L'enseignant {$aff->enseignant->user->name} a déjà cours ({$c->matiere->nom}, {$c->classe->niveau} {$c->classe->section}) de {$plage}.";
            }
            if ($request->salle_id && $c->salle_id == $request->salle_id) {
                $conflits[] = "La salle {$c->salle->nom} est déjà occupée ({$c->classe->niveau} {$c->classe->section}) de {$plage}.";
            }
            if ($c->classe_id === $aff->classe_id) {
                $conflits[] = "La classe {$aff->classe->niveau} {$aff->classe->section} a déjà {$c->matiere->nom} de {$plage}.";
            }
        }

        if ($conflits) {
            back()->withInput()->withErrors(['conflit' => $conflits])->throwResponse();
        }

        return [
            'classe_id'      => $aff->classe_id,
            'matiere_id'     => $aff->matiere_id,
            'enseignant_id'  => $aff->enseignant_id,
            'salle_id'       => $request->salle_id,
            'jour'           => $request->jour,
            'heure_debut'    => $debut,
            'heure_fin'      => $fin,
            'annee_scolaire' => $aff->annee_scolaire,
        ];
    }

    /** Durée d'un créneau en heures */
    private function duree(string $debut, string $fin): float
    {
        [$h1, $m1] = array_map('intval', explode(':', $debut));
        [$h2, $m2] = array_map('intval', explode(':', $fin));

        return round((($h2 * 60 + $m2) - ($h1 * 60 + $m1)) / 60, 2);
    }
}