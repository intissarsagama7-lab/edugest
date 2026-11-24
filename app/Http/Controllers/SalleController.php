<?php

namespace App\Http\Controllers;

use App\Models\Salle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalleController extends Controller
{
    /** Liste + recherche */
    public function index(Request $request)
    {
        $salles = Salle::query()
            ->when($request->q, fn ($query, $q) => $query->where('nom', 'like', "%{$q}%"))
            ->withCount('creneaux')
            ->orderBy('nom')
            ->paginate(15)
            ->withQueryString();

        return view('salles.index', compact('salles'));
    }

    /** Formulaire d'ajout */
    public function create()
    {
        $salle = new Salle(['capacite' => 30, 'disponible' => true]);

        return view('salles.form', compact('salle'));
    }

    /** Enregistrer une nouvelle salle */
    public function store(Request $request)
    {
        Salle::create($this->validated($request));

        return redirect()->route('salles.index')->with('success', 'Salle ajoutée avec succès.');
    }

    /** Formulaire de modification */
    public function edit(Salle $salle)
    {
        return view('salles.form', compact('salle'));
    }

    /** Enregistrer les modifications */
    public function update(Request $request, Salle $salle)
    {
        $salle->update($this->validated($request, $salle));

        return redirect()->route('salles.index')->with('success', 'Salle modifiée avec succès.');
    }

    /** Suppression contrôlée : interdite si la salle est utilisée dans l'emploi du temps */
    public function destroy(Salle $salle)
    {
        if ($salle->creneaux()->exists()) {
            return back()->with('error', 'Impossible de supprimer : cette salle est utilisée dans l\'emploi du temps.');
        }

        $salle->delete(); // soft delete

        return redirect()->route('salles.index')->with('success', 'Salle supprimée.');
    }

    /** Règles de validation communes (ajout + modification) */
    private function validated(Request $request, ?Salle $salle = null): array
    {
        $data = $request->validate([
            'nom' => [
                'required', 'string', 'max:50',
                // nom unique dans la même école (on ignore la salle en cours de modification)
                Rule::unique('salles')
                    ->where('ecole_id', $request->user()->ecole_id)
                    ->whereNull('deleted_at')
                    ->ignore($salle?->id),
            ],
            'capacite' => ['required', 'integer', 'min:1', 'max:200'],
        ], [
            'nom.required'      => 'Le nom de la salle est obligatoire.',
            'nom.unique'        => 'Une salle porte déjà ce nom dans votre école.',
            'capacite.required' => 'La capacité est obligatoire.',
            'capacite.min'      => 'La capacité doit être au moins 1.',
        ]);

        $data['disponible'] = $request->boolean('disponible');

        return $data;
    }
}