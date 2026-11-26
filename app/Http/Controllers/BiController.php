<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use App\Services\BiService;
use Illuminate\Http\Request;

/**
 * Module Business Intelligence & Aide à la décision (admin + directeur).
 */
class BiController extends Controller
{
    public function __construct(private BiService $bi) {}

    /** Année analysée : paramètre ?annee=..., sinon l'année courante de l'école */
    private function annee(Request $request): string
    {
        $annees = $this->bi->annees();
        $annee  = $request->get('annee', $request->user()->ecole->annee_scolaire_courante);

        return in_array($annee, $annees) ? $annee : (end($annees) ?: $annee);
    }

    private function commun(Request $request): array
    {
        return ['annee' => $this->annee($request), 'annees' => $this->bi->annees()];
    }

    public function general(Request $request)
    {
        $c = $this->commun($request);

        return view('bi.general', $c + ['d' => $this->bi->general($c['annee'])]);
    }

    public function financier(Request $request)
    {
        $c = $this->commun($request);

        return view('bi.financier', $c + ['d' => $this->bi->financier($c['annee'])]);
    }

    public function pedagogique(Request $request)
    {
        $c = $this->commun($request);

        return view('bi.pedagogique', $c + ['d' => $this->bi->pedagogique($c['annee'], $request->integer('trimestre') ?: null)]);
    }

    public function absences(Request $request)
    {
        $c = $this->commun($request);

        return view('bi.absences', $c + ['d' => $this->bi->absences($c['annee'])]);
    }

    public function risques(Request $request)
    {
        return view('bi.risques', ['d' => $this->bi->risques()]);
    }

    /** Génère une alerte (message interne) au directeur et aux titulaires des élèves critiques */
    public function alertes(Request $request)
    {
        $user = $request->user();
        $critiques = $this->bi->risques()['liste']->where('niveau', 'critique');

        if ($critiques->isEmpty()) {
            return back()->with('success', 'Aucun élève en risque critique : aucune alerte envoyée.');
        }

        $lignes = $critiques->map(fn ($l) => "• {$l['eleve']->prenom} {$l['eleve']->nom} ({$l['eleve']->classe?->niveau} {$l['eleve']->classe?->section}) — score {$l['score']}/100 — "
            . implode(', ', $l['actions']))->join("\n");

        $destinataires = User::where('ecole_id', $user->ecole_id)->where('role', User::DIRECTEUR)->pluck('id')
            ->merge(Classe::with('titulaire')->whereIn('id', $critiques->pluck('eleve.classe_id')->unique())->get()->pluck('titulaire.user_id'))
            ->filter()->unique()->reject(fn ($id) => $id === $user->id);

        $message = Message::create([
            'sender_id' => $user->id,
            'objet'     => 'Alerte Early Warning — ' . $critiques->count() . ' élève(s) en risque critique',
            'corps'     => "Bonjour,\n\nLe système d'alerte précoce a identifié les élèves suivants en risque critique :\n\n{$lignes}\n\nMerci d'organiser une intervention rapide (entretien famille, soutien, suivi).\n\nCordialement.",
            'categorie' => 'systeme',
            'statut'    => 'envoye',
            'sent_at'   => now(),
        ]);
        foreach ($destinataires as $id) {
            MessageRecipient::create(['message_id' => $message->id, 'user_id' => $id]);
        }

        return back()->with('success', 'Alerte envoyée à ' . $destinataires->count() . ' destinataire(s) (directeur et enseignants titulaires).');
    }

    public function strategique(Request $request)
    {
        return view('bi.strategique', ['d' => $this->bi->strategique()]);
    }
}
