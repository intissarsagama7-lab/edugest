<?php

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\Classe;
use App\Models\Enseignant;
use App\Models\Matiere;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AffectationController extends Controller
{
    public function store(Request $request, Enseignant $enseignant)
    {
        $ecoleId = $request->user()->ecole_id;
        $annee   = $request->user()->ecole->annee_scolaire_courante;

        $data = $request->validate([
            'classe_id'  => ['required', Rule::exists('classes', 'id')->where('ecole_id', $ecoleId)],
            'matiere_id' => ['required', Rule::exists('matieres', 'id')->where('ecole_id', $ecoleId)],
        ], [
            'classe_id.required'  => 'Choisissez une classe.',
            'matiere_id.required' => 'Choisissez une matière.',
        ]);

        $classe  = Classe::findOrFail($data['classe_id']);
        $matiere = Matiere::findOrFail($data['matiere_id']);

        if ($classe->niveau !== $matiere->niveau) {
            return back()->with('error', "La matière « {$matiere->nom} » est du niveau {$matiere->niveau}, pas du niveau de la classe ({$classe->niveau}).");
        }

        $existante = Affectation::with('enseignant.user')
            ->where('classe_id', $classe->id)
            ->where('matiere_id', $matiere->id)
            ->where('annee_scolaire', $annee)
            ->first();

        if ($existante) {
            return back()->with('error', "{$matiere->nom} en {$classe->niveau} {$classe->section} est déjà assurée par {$existante->enseignant->user->name}.");
        }

        Affectation::create([
            'enseignant_id'  => $enseignant->id,
            'classe_id'      => $classe->id,
            'matiere_id'     => $matiere->id,
            'annee_scolaire' => $annee,
        ]);

        return back()->with('success', "Affectation ajoutée : {$matiere->nom} — {$classe->niveau} {$classe->section}.");
    }

    public function destroy(Affectation $affectation)
    {
        if ($affectation->classe->creneaux()
            ->where('matiere_id', $affectation->matiere_id)
            ->where('enseignant_id', $affectation->enseignant_id)
            ->exists()) {
            return back()->with('error', 'Impossible : cette affectation est utilisée dans l\'emploi du temps.');
        }

        // Simple lien sans historique : suppression définitive (libère la contrainte unique)
        $affectation->forceDelete();

        return back()->with('success', 'Affectation retirée.');
    }
}