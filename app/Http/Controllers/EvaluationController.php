<?php

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\Classe;
use App\Models\Evaluation;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EvaluationController extends Controller
{
    public const TYPES = ['controle' => 'Contrôle continu', 'examen' => 'Examen trimestriel'];

    public function index(Request $request)
    {
        $user  = $request->user();
        $annee = $user->ecole->annee_scolaire_courante;

        $evaluations = Evaluation::query()
            ->with(['classe', 'matiere', 'enseignant.user'])
            ->withCount('notes')
            ->where('annee_scolaire', $annee)
            ->when($user->hasRole('enseignant'), fn ($q) => $q->where('enseignant_id', $user->enseignant?->id ?? 0))
            ->when($request->classe_id, fn ($q, $c) => $q->where('classe_id', $c))
            ->when($request->trimestre, fn ($q, $t) => $q->where('trimestre', $t))
            ->orderByDesc('date_eval')
            ->paginate(20)
            ->withQueryString();

        $classes = Classe::where('annee_scolaire', $annee)->orderBy('niveau')->orderBy('section')->get();

        return view('evaluations.index', compact('evaluations', 'classes'));
    }

    public function create(Request $request)
    {
        return view('evaluations.form', [
            'evaluation'   => new Evaluation(['trimestre' => 1, 'type' => 'controle', 'bareme' => 20, 'date_eval' => now()]),
            'affectations' => $this->affectations($request),
            'types'        => self::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);

        $affectation = Affectation::findOrFail($data['affectation_id']);

        $evaluation = Evaluation::create([
            'classe_id'      => $affectation->classe_id,
            'matiere_id'     => $affectation->matiere_id,
            'enseignant_id'  => $affectation->enseignant_id,
            'titre'          => $data['titre'],
            'type'           => $data['type'],
            'trimestre'      => $data['trimestre'],
            'date_eval'      => $data['date_eval'],
            'bareme'         => $data['bareme'],
            'annee_scolaire' => $request->user()->ecole->annee_scolaire_courante,
        ]);

        return redirect()->route('evaluations.notes', $evaluation)
            ->with('success', 'Évaluation créée. Saisissez maintenant les notes.');
    }

    public function edit(Request $request, Evaluation $evaluation)
    {
        $this->autoriser($request, $evaluation);

        return view('evaluations.form', [
            'evaluation'   => $evaluation->load(['classe', 'matiere']),
            'affectations' => collect(),
            'types'        => self::TYPES,
        ]);
    }

    public function update(Request $request, Evaluation $evaluation)
    {
        $this->autoriser($request, $evaluation);
        $data = $this->validated($request, false);

        // Le barème ne peut pas descendre sous la meilleure note déjà saisie
        $max = $evaluation->notes()->max('valeur');
        if ($max !== null && $data['bareme'] < $max) {
            return back()->withInput()->with('error', "Le barème ne peut pas être inférieur à la note la plus haute déjà saisie ({$max}).");
        }

        $evaluation->update($data);

        return redirect()->route('evaluations.index')->with('success', 'Évaluation modifiée.');
    }

    /** Suppression contrôlée : interdite tant que des notes existent */
    public function destroy(Request $request, Evaluation $evaluation)
    {
        $this->autoriser($request, $evaluation);

        if ($evaluation->notes()->exists()) {
            return back()->with('error', 'Impossible de supprimer : des notes sont saisies. Videz d\'abord les notes.');
        }

        $evaluation->forceDelete();

        return redirect()->route('evaluations.index')->with('success', 'Évaluation supprimée.');
    }

    /** Grille de saisie des notes de toute la classe */
    public function notes(Request $request, Evaluation $evaluation)
    {
        $this->autoriser($request, $evaluation);
        $evaluation->load(['classe', 'matiere']);

        $eleves = $evaluation->classe->eleves()
            ->where('statut', 'actif')
            ->orderBy('nom')->orderBy('prenom')
            ->get();

        $notes = $evaluation->notes()->get()->keyBy('eleve_id');

        return view('evaluations.notes', compact('evaluation', 'eleves', 'notes'));
    }

    /** Enregistrement de la grille : note vide = note supprimée */
    public function saveNotes(Request $request, Evaluation $evaluation)
    {
        $this->autoriser($request, $evaluation);

        $request->validate([
            'notes'   => ['array'],
            'notes.*' => ['nullable', 'numeric', 'min:0', 'max:' . $evaluation->bareme],
        ], [
            'notes.*.numeric' => 'Chaque note doit être un nombre.',
            'notes.*.min'     => 'Une note ne peut pas être négative.',
            'notes.*.max'     => "Une note ne peut pas dépasser le barème ({$evaluation->bareme}).",
        ]);

        $elevesClasse = $evaluation->classe->eleves()->pluck('id')->all();

        DB::transaction(function () use ($request, $evaluation, $elevesClasse) {
            foreach ($request->input('notes', []) as $eleveId => $valeur) {
                if (! in_array((int) $eleveId, $elevesClasse)) {
                    continue; // sécurité : uniquement les élèves de la classe
                }

                if ($valeur === null || $valeur === '') {
                    Note::where('evaluation_id', $evaluation->id)->where('eleve_id', $eleveId)->forceDelete();
                    continue;
                }

                Note::updateOrCreate(
                    ['evaluation_id' => $evaluation->id, 'eleve_id' => $eleveId],
                    ['valeur' => str_replace(',', '.', $valeur)]
                );
            }
        });

        return redirect()->route('evaluations.notes', $evaluation)->with('success', 'Notes enregistrées.');
    }

    // ------------------------------------------------------------------

    /** Un enseignant ne gère que ses propres évaluations */
    private function autoriser(Request $request, Evaluation $evaluation): void
    {
        $user = $request->user();
        if ($user->hasRole('enseignant') && $evaluation->enseignant_id !== $user->enseignant?->id) {
            abort(403, 'Cette évaluation ne vous appartient pas.');
        }
    }

    /** Affectations disponibles (enseignant : les siennes ; admin/directeur : toutes) */
    private function affectations(Request $request)
    {
        $user = $request->user();

        return Affectation::with(['classe', 'matiere', 'enseignant.user'])
            ->where('annee_scolaire', $user->ecole->annee_scolaire_courante)
            ->when($user->hasRole('enseignant'), fn ($q) => $q->where('enseignant_id', $user->enseignant?->id ?? 0))
            ->get()
            ->sortBy(fn ($a) => $a->classe->niveau . $a->classe->section . $a->matiere->nom);
    }

    private function validated(Request $request, bool $creation): array
    {
        $user = $request->user();

        $rules = [
            'titre'     => ['required', 'string', 'max:150'],
            'type'      => ['required', Rule::in(array_keys(self::TYPES))],
            'trimestre' => ['required', 'integer', 'between:1,3'],
            'date_eval' => ['required', 'date'],
            'bareme'    => ['required', 'numeric', 'min:1', 'max:100'],
        ];

        if ($creation) {
            $rules['affectation_id'] = [
                'required',
                Rule::exists('affectations', 'id')
                    ->where('ecole_id', $user->ecole_id)
                    ->when($user->hasRole('enseignant'), fn ($r) => $r->where('enseignant_id', $user->enseignant?->id ?? 0)),
            ];
        }

        return $request->validate($rules, [
            'affectation_id.required' => 'Choisissez la classe et la matière.',
            'affectation_id.exists'   => 'Cette classe/matière ne vous est pas affectée.',
            'titre.required'          => 'Le titre est obligatoire.',
        ]);
    }
}