<?php

namespace App\Http\Controllers;

use App\Models\Matiere;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MatiereController extends Controller
{
    public function index(Request $request)
    {
        $matieres = Matiere::query()
            ->when($request->q, fn ($query, $q) => $query->where('nom', 'like', "%{$q}%"))
            ->when($request->niveau, fn ($query, $n) => $query->where('niveau', $n))
            ->withCount(['affectations', 'evaluations'])
            ->orderBy('niveau')->orderBy('nom')
            ->paginate(15)
            ->withQueryString();

        $niveaux = config('ecole.niveaux');

        return view('matieres.index', compact('matieres', 'niveaux'));
    }

    public function create()
    {
        $matiere = new Matiere(['coefficient' => 1]);
        $niveaux = config('ecole.niveaux');

        return view('matieres.form', compact('matiere', 'niveaux'));
    }

    public function store(Request $request)
    {
        Matiere::create($this->validated($request));

        return redirect()->route('matieres.index')->with('success', 'Matière ajoutée avec succès.');
    }

    public function edit(Matiere $matiere)
    {
        $niveaux = config('ecole.niveaux');

        return view('matieres.form', compact('matiere', 'niveaux'));
    }

    public function update(Request $request, Matiere $matiere)
    {
        $matiere->update($this->validated($request, $matiere));

        return redirect()->route('matieres.index')->with('success', 'Matière modifiée avec succès.');
    }

    /** Suppression contrôlée : interdite si des notes ou des affectations enseignant y sont rattachées */
    public function destroy(Matiere $matiere)
    {
        if ($matiere->evaluations()->exists()) {
            return back()->with('error', 'Impossible de supprimer : des évaluations/notes sont rattachées à cette matière.');
        }
        if ($matiere->affectations()->exists()) {
            return back()->with('error', 'Impossible de supprimer : cette matière est affectée à un enseignant.');
        }

        $matiere->delete();

        return redirect()->route('matieres.index')->with('success', 'Matière supprimée.');
    }

    private function validated(Request $request, ?Matiere $matiere = null): array
    {
        return $request->validate([
            'nom' => [
                'required', 'string', 'max:100',
                // même nom interdit deux fois pour le même niveau dans la même école
                Rule::unique('matieres')
                    ->where('ecole_id', $request->user()->ecole_id)
                    ->where('niveau', $request->niveau)
                    ->whereNull('deleted_at')
                    ->ignore($matiere?->id),
            ],
            'coefficient' => ['required', 'numeric', 'min:0.5', 'max:10'],
            'niveau'      => ['required', Rule::in(array_keys(config('ecole.niveaux')))],
        ], [
            'nom.required'         => 'Le nom de la matière est obligatoire.',
            'nom.unique'           => 'Cette matière existe déjà pour ce niveau.',
            'coefficient.required' => 'Le coefficient est obligatoire.',
            'coefficient.min'      => 'Le coefficient doit être au moins 0,5.',
            'niveau.required'      => 'Le niveau est obligatoire.',
        ]);
    }
}