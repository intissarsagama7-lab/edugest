<?php

namespace App\Http\Controllers;

use App\Models\Frais;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FraisController extends Controller
{
    public const TYPES = [
        'inscription' => "Frais d'inscription",
        'scolarite'   => 'Scolarité annuelle',
        'tranche'     => 'Tranche',
    ];

    public function index(Request $request)
    {
        $annee = $request->get('annee', $request->user()->ecole->annee_scolaire_courante);

        $frais = Frais::where('annee_scolaire', $annee)
            ->withCount('paiements')
            ->orderBy('niveau')->orderBy('echeance')
            ->get()
            ->groupBy('niveau');

        return view('frais.index', [
            'frais'   => $frais,
            'annee'   => $annee,
            'niveaux' => config('ecole.niveaux'),
            'types'   => self::TYPES,
        ]);
    }

    public function create(Request $request)
    {
        $frais = new Frais([
            'annee_scolaire' => $request->user()->ecole->annee_scolaire_courante,
            'type'           => 'tranche',
        ]);

        return view('frais.form', $this->formData($frais));
    }

    public function store(Request $request)
    {
        Frais::create($this->validated($request));

        return redirect()->route('frais.index')->with('success', 'Frais ajouté à la grille tarifaire.');
    }

    public function edit(Frais $frais)
    {
        return view('frais.form', $this->formData($frais));
    }

    public function update(Request $request, Frais $frais)
    {
        $frais->update($this->validated($request));

        return redirect()->route('frais.index')->with('success', 'Frais modifié.');
    }

    /** Suppression contrôlée : interdite si des paiements y sont rattachés */
    public function destroy(Frais $frais)
    {
        if ($frais->paiements()->exists()) {
            return back()->with('error', 'Impossible de supprimer : des paiements sont rattachés à ce frais.');
        }

        $frais->delete();

        return redirect()->route('frais.index')->with('success', 'Frais supprimé.');
    }

    private function formData(Frais $frais): array
    {
        return ['frais' => $frais, 'niveaux' => config('ecole.niveaux'), 'types' => self::TYPES];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'niveau'         => ['required', Rule::in(array_keys(config('ecole.niveaux')))],
            'type'           => ['required', Rule::in(array_keys(self::TYPES))],
            'libelle'        => ['required', 'string', 'max:100'],
            'montant'        => ['required', 'numeric', 'min:0.001', 'max:100000'],
            'echeance'       => ['nullable', 'date'],
            'annee_scolaire' => ['required', 'regex:/^\d{4}-\d{4}$/'],
        ], [
            'libelle.required' => 'Le libellé est obligatoire (ex. Tranche 1).',
            'montant.required' => 'Le montant est obligatoire.',
            'montant.min'      => 'Le montant doit être positif.',
        ]);
    }
}