<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Enseignant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClasseController extends Controller
{
    public function index(Request $request)
    {
        $annee = $request->get('annee', $request->user()->ecole->annee_scolaire_courante);

        $classes = Classe::query()
            ->with('titulaire.user')
            ->withCount(['eleves' => fn ($q) => $q->where('statut', 'actif')])
            ->where('annee_scolaire', $annee)
            ->when($request->niveau, fn ($q, $n) => $q->where('niveau', $n))
            ->orderBy('niveau')->orderBy('section')
            ->paginate(20)
            ->withQueryString();

        // Années disponibles pour le filtre (historique pluriannuel)
        $annees  = Classe::query()->distinct()->orderByDesc('annee_scolaire')->pluck('annee_scolaire');
        $niveaux = config('ecole.niveaux');

        return view('classes.index', compact('classes', 'annees', 'annee', 'niveaux'));
    }

    public function create(Request $request)
    {
        $classe = new Classe([
            'capacite'       => 30,
            'annee_scolaire' => $request->user()->ecole->annee_scolaire_courante,
        ]);

        return view('classes.form', $this->formData($classe));
    }

    public function store(Request $request)
    {
        Classe::create($this->validated($request));

        return redirect()->route('classes.index')->with('success', 'Classe ajoutée avec succès.');
    }

    public function edit(Classe $classe)
    {
        return view('classes.form', $this->formData($classe));
    }

    public function update(Request $request, Classe $classe)
    {
        $classe->update($this->validated($request, $classe));

        return redirect()->route('classes.index')->with('success', 'Classe modifiée avec succès.');
    }

    /** Suppression contrôlée : impossible si des élèves sont encore affectés */
       /** Suppression contrôlée */
    public function destroy(Classe $classe)
    {
        $nb = $classe->eleves()->count();
        if ($nb > 0) {
            return back()->with('error', "Impossible de supprimer : {$nb} élève(s) sont encore affectés à cette classe. Réaffectez-les d'abord.");
        }

        if ($classe->evaluations()->exists() || $classe->creneaux()->exists()) {
            return back()->with('error', 'Impossible de supprimer : cette classe possède un emploi du temps ou des évaluations (historique à conserver).');
        }

        if ($classe->affectations()->exists()) {
            return back()->with('error', 'Impossible de supprimer : retirez d\'abord les affectations enseignants de cette classe.');
        }

        // Aucune donnée historique : suppression définitive (libère le nom de la classe)
        $classe->forceDelete();

        return redirect()->route('classes.index')->with('success', 'Classe supprimée.');
    }

    /** Données communes au formulaire */
    private function formData(Classe $classe): array
    {
        return [
            'classe'      => $classe,
            'niveaux'     => config('ecole.niveaux'),
            'enseignants' => Enseignant::with('user')->get()->sortBy('user.name'),
        ];
    }

    private function validated(Request $request, ?Classe $classe = null): array
    {
        // La capacité ne peut pas être inférieure à l'effectif actuel
        $effectif = $classe ? $classe->eleves()->where('statut', 'actif')->count() : 0;

        return $request->validate([
            'niveau'  => ['required', Rule::in(array_keys(config('ecole.niveaux')))],
            'section' => [
                'required', 'string', 'max:10',
                Rule::unique('classes')
                    ->where('ecole_id', $request->user()->ecole_id)
                    ->where('niveau', $request->niveau)
                    ->where('annee_scolaire', $request->annee_scolaire)
                    ->whereNull('deleted_at')
                    ->ignore($classe?->id),
            ],
            'capacite'       => ['required', 'integer', 'min:' . max(1, $effectif), 'max:60'],
            'annee_scolaire' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'titulaire_id'   => [
                'nullable',
                Rule::exists('enseignants', 'id')->where('ecole_id', $request->user()->ecole_id),
            ],
        ], [
            'section.unique'       => 'Cette classe (niveau + section) existe déjà pour cette année scolaire.',
            'capacite.min'         => "La capacité ne peut pas être inférieure à l'effectif actuel ({$effectif} élèves).",
            'annee_scolaire.regex' => "L'année scolaire doit être au format 2026-2027.",
            'titulaire_id.exists'  => 'Enseignant invalide.',
        ]);
    }
}