<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use Illuminate\Http\Request;

/**
 * Page d'accueil après connexion. Le contenu varie selon le rôle.
 * Les vrais dashboards BI arrivent au Step 6.
 */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $stats = [];
        if ($user->hasRole('admin', 'directeur', 'comptable')) {
            // Le scope multi-école filtre automatiquement sur l'école de l'utilisateur
            $stats = [
                'eleves'      => Eleve::where('statut', 'actif')->count(),
                'enseignants' => Enseignant::count(),
                'classes'     => Classe::where('annee_scolaire', $user->ecole->annee_scolaire_courante)->count(),
            ];
        }

        $enfants = $user->hasRole('parent') ? $user->enfants()->with('classe')->get() : collect();

        return view('dashboard', compact('user', 'stats', 'enfants'));
    }
}
