<?php

namespace App\Http\Controllers;

use App\Models\Eleve;
use App\Models\Frais;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Paiement;
use App\Services\FinanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaiementController extends Controller
{
    public const MODES = [
        'especes'  => 'Espèces',
        'virement' => 'Virement bancaire',
        'cheque'   => 'Chèque',
        'mobile'   => 'Paiement mobile',
    ];

    public function __construct(private FinanceService $finance) {}

    /** Liste : comptable/admin = tous les paiements ; parent = ses enfants */
    public function index(Request $request)
    {
        $user  = $request->user();
        $annee = $user->ecole->annee_scolaire_courante;

        if ($user->hasRole('parent')) {
            $enfants = $user->enfants()->with('classe')->get()->map(function ($e) use ($annee) {
                $e->situation = $this->finance->situation($e, $annee);
                $e->mesPaiements = Paiement::with('frais')->where('eleve_id', $e->id)
                    ->where('annee_scolaire', $annee)->orderByDesc('date_paiement')->get();

                return $e;
            });

            return view('paiements.parent', ['enfants' => $enfants, 'modes' => self::MODES, 'annee' => $annee]);
        }

        $paiements = Paiement::query()
            ->with(['eleve.classe', 'frais'])
            ->where('annee_scolaire', $annee)
            ->when($request->q, fn ($q, $s) => $q->whereHas('eleve', fn ($e) => $e
                ->where('nom', 'like', "%{$s}%")->orWhere('prenom', 'like', "%{$s}%")->orWhere('matricule', 'like', "%{$s}%")))
            ->when($request->mode, fn ($q, $m) => $q->where('mode', $m))
            ->orderByDesc('date_paiement')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $totalAnnee = Paiement::where('annee_scolaire', $annee)->sum('montant');
        $totalMois  = Paiement::where('annee_scolaire', $annee)
            ->whereBetween('date_paiement', [now()->startOfMonth(), now()->endOfMonth()])->sum('montant');

        return view('paiements.index', [
            'paiements'  => $paiements,
            'modes'      => self::MODES,
            'totalAnnee' => $totalAnnee,
            'totalMois'  => $totalMois,
            'annee'      => $annee,
        ]);
    }

    public function create(Request $request)
    {
        return view('paiements.form', $this->formData($request, new Paiement([
            'date_paiement' => now(),
            'mode'          => 'especes',
            'eleve_id'      => $request->eleve_id,
        ])));
    }

    public function store(Request $request)
    {
        $data  = $this->validated($request);
        $annee = $request->user()->ecole->annee_scolaire_courante;

        $paiement = DB::transaction(function () use ($request, $data, $annee) {
            // 1) Enregistrement du paiement
            $paiement = Paiement::create($data + [
                'annee_scolaire' => $annee,
                'enregistre_par' => $request->user()->id,
            ]);

            // 2) Nouveau solde + 3) lien du reçu + 4) message automatique au(x) parent(s)
            $this->notifierParents($request, $paiement);

            return $paiement;
        });

        return redirect()->route('paiements.index')->with('success',
            'Paiement de ' . FinanceService::dt($paiement->montant) . ' enregistré. Reçu généré et parent(s) notifié(s).');
    }

    public function edit(Request $request, Paiement $paiement)
    {
        return view('paiements.form', $this->formData($request, $paiement));
    }

    public function update(Request $request, Paiement $paiement)
    {
        $paiement->update($this->validated($request)); // modification journalisée (audit)

        return redirect()->route('paiements.index')->with('success', 'Paiement corrigé.');
    }

    /** Annulation (soft delete, journalisée) */
    public function destroy(Paiement $paiement)
    {
        $paiement->delete();

        return redirect()->route('paiements.index')->with('success', 'Paiement annulé.');
    }

    /** Reçu PDF : comptable/admin ou parent de l'élève */
    public function recu(Request $request, Paiement $paiement)
    {
        $user = $request->user();
        $paiement->load(['eleve.classe', 'eleve.ecole', 'frais', 'enregistrePar']);

        $ok = $user->hasRole('admin', 'comptable')
            || ($user->hasRole('parent') && $user->enfants()->where('eleves.id', $paiement->eleve_id)->exists());
        abort_unless($ok, 403);

        $situation = $this->finance->situation($paiement->eleve, $paiement->annee_scolaire);

        return Pdf::loadView('paiements.recu', [
            'paiement'  => $paiement,
            'situation' => $situation,
            'modes'     => self::MODES,
        ])->setPaper('a5', 'landscape')
          ->download("recu_{$paiement->id}_{$paiement->eleve->nom}.pdf");
    }

    // ------------------------------------------------------------------

    /** Message automatique au(x) parent(s) après paiement (cahier des charges §8.2) */
    private function notifierParents(Request $request, Paiement $paiement): void
    {
        $eleve = $paiement->eleve()->with(['parents', 'classe', 'ecole'])->first();
        if ($eleve->parents->isEmpty()) {
            return;
        }

        $situation = $this->finance->situation($eleve, $paiement->annee_scolaire);
        $lienRecu  = route('paiements.recu', $paiement);

        $corps = "Bonjour,\n\n"
            . "Nous confirmons la réception d'un paiement pour {$eleve->nom_complet}"
            . ($eleve->classe ? " ({$eleve->classe->niveau} {$eleve->classe->section})" : '') . ".\n\n"
            . '• Montant payé : ' . FinanceService::dt($paiement->montant) . "\n"
            . '• Date : ' . $paiement->date_paiement->format('d/m/Y') . "\n"
            . '• Mode de paiement : ' . (self::MODES[$paiement->mode] ?? $paiement->mode) . "\n"
            . ($paiement->reference ? "• Référence : {$paiement->reference}\n" : '')
            . '• Nouveau solde restant : ' . FinanceService::dt($situation['reste']) . "\n\n"
            . "Télécharger le reçu : {$lienRecu}\n\n"
            . "Cordialement,\nLe service comptabilité — {$eleve->ecole->nom}";

        $message = Message::create([
            'sender_id' => $request->user()->id,
            'eleve_id'  => $eleve->id,
            'objet'     => 'Paiement reçu — ' . FinanceService::dt($paiement->montant),
            'corps'     => $corps,
            'categorie' => 'systeme',
            'statut'    => 'envoye',
            'sent_at'   => now(),
        ]);

        // Journalisation : une ligne par destinataire (date d'envoi = sent_at, lecture = read_at)
        foreach ($eleve->parents as $parent) {
            MessageRecipient::create(['message_id' => $message->id, 'user_id' => $parent->id]);
        }

        $paiement->update(['recu_path' => $lienRecu]);
    }

    private function formData(Request $request, Paiement $paiement): array
    {
        $annee = $request->user()->ecole->annee_scolaire_courante;

        return [
            'paiement' => $paiement,
            'eleves'   => Eleve::with('classe')->where('statut', 'actif')->orderBy('nom')->orderBy('prenom')->get(),
            'frais'    => Frais::where('annee_scolaire', $annee)->orderBy('niveau')->orderBy('echeance')->get(),
            'modes'    => self::MODES,
        ];
    }

    private function validated(Request $request): array
    {
        $ecoleId = $request->user()->ecole_id;

        $data = $request->validate([
            'eleve_id'      => ['required', Rule::exists('eleves', 'id')->where('ecole_id', $ecoleId)],
            'frais_id'      => ['nullable', Rule::exists('frais', 'id')->where('ecole_id', $ecoleId)],
            'montant'       => ['required', 'numeric', 'min:0.001', 'max:100000'],
            'date_paiement' => ['required', 'date', 'before_or_equal:today'],
            'mode'          => ['required', Rule::in(array_keys(self::MODES))],
            'reference'     => ['nullable', 'string', 'max:100'],
        ], [
            'eleve_id.required'             => "Choisissez l'élève.",
            'montant.required'              => 'Le montant est obligatoire.',
            'montant.min'                   => 'Le montant doit être positif.',
            'date_paiement.before_or_equal' => 'La date de paiement ne peut pas être dans le futur.',
        ]);

        // Le frais choisi doit correspondre au niveau de l'élève
        if (! empty($data['frais_id'])) {
            $eleve = Eleve::with('classe')->find($data['eleve_id']);
            $frais = Frais::find($data['frais_id']);
            if ($eleve->classe && $frais->niveau !== $eleve->classe->niveau) {
                back()->withInput()->withErrors(['frais_id' => "Ce frais concerne le niveau {$frais->niveau}, pas celui de l'élève ({$eleve->classe->niveau})."])->throwResponse();
            }
        }

        return $data;
    }
}