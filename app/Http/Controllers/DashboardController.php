<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\MessageRecipient;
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
            $stats = [
                'eleves'      => Eleve::where('statut', 'actif')->count(),
                'enseignants' => Enseignant::count(),
                'classes'     => Classe::where('annee_scolaire', $user->ecole->annee_scolaire_courante)->count(),
            ];
        }

        $enfants = $user->hasRole('parent') ? $user->enfants()->with('classe')->get() : collect();

                // 5 derniers messages reçus (envoyés, non masqués)
        $messages = MessageRecipient::with('message.sender')
            ->where('user_id', $user->id)
            ->whereNull('hidden_at')
            ->whereHas('message', fn ($q) => $q->where('statut', '!=', 'brouillon'))
            ->latest()
            ->take(5)
            ->get();

        $nonLus = MessageRecipient::where('user_id', $user->id)
            ->whereNull('read_at')->whereNull('hidden_at')
            ->whereHas('message', fn ($q) => $q->where('statut', '!=', 'brouillon'))
            ->count();

        return view('dashboard', compact('user', 'stats', 'enfants', 'messages', 'nonLus'));
    }
}