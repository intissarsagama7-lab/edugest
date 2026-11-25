<?php

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\AuditLog;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    /** Boîtes : réception, envoyés, brouillons */
    public function index(Request $request)
    {
        $user  = $request->user();
        $boite = $request->get('boite', 'reception');

        if ($boite === 'reception') {
            $items = MessageRecipient::with(['message.sender', 'message.eleve'])
                ->where('user_id', $user->id)
                ->whereNull('hidden_at')
                ->whereHas('message', fn ($q) => $q->where('statut', '!=', 'brouillon'))
                ->orderByDesc('id')
                ->paginate(20)->withQueryString();
        } else {
            $items = Message::with(['recipients.user', 'eleve'])
                ->where('sender_id', $user->id)
                ->when($boite === 'brouillons',
                    fn ($q) => $q->where('statut', 'brouillon'),
                    fn ($q) => $q->where('statut', '!=', 'brouillon'))
                ->orderByDesc('updated_at')
                ->paginate(20)->withQueryString();
        }

        $compteurs = [
            'nonLus'     => $this->nonLus($user),
            'brouillons' => Message::where('sender_id', $user->id)->where('statut', 'brouillon')->count(),
        ];

        return view('messages.index', compact('items', 'boite', 'compteurs'));
    }

    /** Nouveau message (ou réponse avec ?repondre=ID) */
    public function create(Request $request)
    {
        $user    = $request->user();
        $message = new Message(['categorie' => 'normal']);
        $selection = [];

        if ($request->repondre) {
            $original = Message::findOrFail($request->repondre);
            abort_unless($original->recipients()->where('user_id', $user->id)->exists(), 403);
            $message->objet    = str_starts_with($original->objet, 'Re :') ? $original->objet : 'Re : ' . $original->objet;
            $message->eleve_id = $original->eleve_id;
            $selection = [$original->sender_id];
        }

        return view('messages.form', $this->formData($user, $message, $selection));
    }

    public function store(Request $request)
    {
        $message = $this->enregistrer($request);

        return $message->statut === 'brouillon'
            ? redirect()->route('messages.index', ['boite' => 'brouillons'])->with('success', 'Brouillon enregistré.')
            : redirect()->route('messages.index', ['boite' => 'envoyes'])->with('success', 'Message envoyé.');
    }

    /** Lecture d'un message (marque comme lu + journalise l'accès) */
    public function show(Request $request, Message $message)
    {
        $user      = $request->user();
        $recipient = $message->recipients()->where('user_id', $user->id)->first();
        $estAuteur = $message->sender_id === $user->id;

        if ($message->statut === 'brouillon') {
            abort_unless($estAuteur, 403);

            return redirect()->route('messages.edit', $message);
        }

        abort_unless($estAuteur || $recipient, 403, 'Vous ne faites pas partie de cette conversation.');

        if ($recipient && ! $recipient->read_at) {
            $recipient->update(['read_at' => now()]);
        }

        // Journalisation des accès à l'historique (qui a consulté quoi et quand)
        AuditLog::create([
            'ecole_id'   => $user->ecole_id,
            'user_id'    => $user->id,
            'table_name' => 'messages',
            'record_id'  => $message->id,
            'action'     => 'viewed',
            'ip_address' => $request->ip(),
        ]);

        $message->load(['sender', 'recipients.user', 'eleve']);

        return view('messages.show', compact('message', 'recipient', 'estAuteur'));
    }

    /** Modification : brouillons uniquement */
    public function edit(Request $request, Message $message)
    {
        $this->brouillonAutorise($request, $message);

        return view('messages.form', $this->formData(
            $request->user(), $message, $message->recipients()->pluck('user_id')->all()
        ));
    }

    public function update(Request $request, Message $message)
    {
        $this->brouillonAutorise($request, $message);
        $message = $this->enregistrer($request, $message);

        return $message->statut === 'brouillon'
            ? redirect()->route('messages.index', ['boite' => 'brouillons'])->with('success', 'Brouillon mis à jour.')
            : redirect()->route('messages.index', ['boite' => 'envoyes'])->with('success', 'Message envoyé.');
    }

    /**
     * Suppression :
     *  - auteur + brouillon  => suppression réelle
     *  - auteur + envoyé     => interdit (immuable)
     *  - destinataire        => masqué de SA boîte uniquement
     */
    public function destroy(Request $request, Message $message)
    {
        $user = $request->user();

        if ($message->sender_id === $user->id && $message->statut === 'brouillon') {
            $message->delete();

            return redirect()->route('messages.index', ['boite' => 'brouillons'])->with('success', 'Brouillon supprimé.');
        }

        $recipient = $message->recipients()->where('user_id', $user->id)->first();

        if (! $recipient) {
            return back()->with('error', 'Un message envoyé ne peut être ni modifié ni supprimé par son expéditeur.');
        }

        $recipient->update(['hidden_at' => now()]);

        return redirect()->route('messages.index')->with('success', 'Message retiré de votre boîte (l\'historique est conservé).');
    }

    /** Réclamation marquée comme traitée (admin / directeur) */
    public function traiter(Request $request, Message $message)
    {
        abort_unless($message->categorie === 'reclamation'
            && $message->recipients()->where('user_id', $request->user()->id)->exists(), 403);

        $message->update(['statut' => 'traite']);

        return back()->with('success', 'Réclamation marquée comme traitée.');
    }

    // ------------------------------------------------------------------

    private function enregistrer(Request $request, ?Message $message = null): Message
    {
        $user     = $request->user();
        $envoyer  = $request->input('action') === 'envoyer';
        $autorises = $this->destinatairesAutorises($user)->pluck('id')->all();
        $eleves    = $this->elevesLies($user)->pluck('id')->all();

        $data = $request->validate([
            'destinataires'   => [$envoyer ? 'required' : 'nullable', 'array'],
            'destinataires.*' => [Rule::in($autorises)],
            'objet'           => ['required', 'string', 'max:200'],
            'corps'           => [$envoyer ? 'required' : 'nullable', 'string', 'max:10000'],
            'eleve_id'        => ['nullable', Rule::in($eleves)],
            'categorie'       => ['nullable', Rule::in(['normal', 'reclamation'])],
        ], [
            'destinataires.required' => 'Choisissez au moins un destinataire.',
            'destinataires.*.in'     => "Vous n'êtes pas autorisé(e) à écrire à ce destinataire.",
            'objet.required'         => "L'objet est obligatoire.",
            'corps.required'         => 'Le message est vide.',
        ]);

        return DB::transaction(function () use ($user, $data, $envoyer, $message) {
            $attrs = [
                'objet'     => $data['objet'],
                'corps'     => $data['corps'] ?? '',
                'eleve_id'  => $data['eleve_id'] ?? null,
                'categorie' => $user->hasRole('parent') ? ($data['categorie'] ?? 'normal') : 'normal',
                'statut'    => $envoyer ? 'envoye' : 'brouillon',
                'sent_at'   => $envoyer ? now() : null,
            ];

            if ($message) {
                $message->update($attrs);
                $message->recipients()->delete();
            } else {
                $message = Message::create($attrs + ['sender_id' => $user->id]);
            }

            foreach (array_unique($data['destinataires'] ?? []) as $userId) {
                MessageRecipient::create(['message_id' => $message->id, 'user_id' => $userId]);
            }

            return $message;
        });
    }

    private function brouillonAutorise(Request $request, Message $message): void
    {
        abort_unless($message->sender_id === $request->user()->id && $message->statut === 'brouillon', 403,
            'Seuls vos brouillons peuvent être modifiés.');
    }

    private function formData(User $user, Message $message, array $selection): array
    {
        return [
            'message'       => $message,
            'destinataires' => $this->destinatairesAutorises($user)->groupBy('role'),
            'selection'     => old('destinataires', $selection),
            'eleves'        => $this->elevesLies($user),
            'roles'         => User::ROLES,
        ];
    }

    /** RBAC de la messagerie : à qui l'utilisateur a-t-il le droit d'écrire ? */
    private function destinatairesAutorises(User $user): Collection
    {
        $q = User::where('ecole_id', $user->ecole_id)
            ->where('actif', true)
            ->where('id', '!=', $user->id);

        switch ($user->role) {
            case User::ADMIN:
            case User::DIRECTEUR:
                break; // tout le monde dans l'école

            case User::COMPTABLE:
                $q->whereIn('role', [User::PARENT, User::ADMIN, User::DIRECTEUR]);
                break;

            case User::ENSEIGNANT:
                $parentIds = DB::table('parent_eleve')
                    ->join('eleves', 'eleves.id', '=', 'parent_eleve.eleve_id')
                    ->whereIn('eleves.classe_id', $this->classesEnseignant($user))
                    ->whereNull('eleves.deleted_at')
                    ->pluck('parent_eleve.parent_id');
                $q->where(fn ($w) => $w->whereIn('id', $parentIds)->orWhereIn('role', [User::ADMIN, User::DIRECTEUR]));
                break;

            case User::PARENT:
                $classeIds = $user->enfants()->pluck('eleves.classe_id')->filter();
                $ensIds = Affectation::whereIn('classe_id', $classeIds)->pluck('enseignant_id')
                    ->merge(Classe::whereIn('id', $classeIds)->pluck('titulaire_id'))
                    ->filter()->unique();
                $userIds = Enseignant::whereIn('id', $ensIds)->pluck('user_id');
                $q->where(fn ($w) => $w->whereIn('id', $userIds)
                    ->orWhereIn('role', [User::ADMIN, User::DIRECTEUR, User::COMPTABLE]));
                break;

            case User::ELEVE:
                $q->whereIn('role', [User::ADMIN, User::DIRECTEUR]);
                break;

            default:
                return collect();
        }

        return $q->orderBy('role')->orderBy('name')->get();
    }

    /** Élèves pouvant être liés au message (fil par élève) */
    private function elevesLies(User $user): Collection
    {
        return match ($user->role) {
            User::PARENT     => $user->enfants()->get(),
            User::ENSEIGNANT => Eleve::whereIn('classe_id', $this->classesEnseignant($user))
                ->where('statut', 'actif')->orderBy('nom')->get(),
            User::ADMIN, User::DIRECTEUR => Eleve::where('statut', 'actif')->orderBy('nom')->get(),
            default => collect(),
        };
    }

    /** Classes où l'enseignant intervient (affectations + titulariat) */
    private function classesEnseignant(User $user): Collection
    {
        $ensId = $user->enseignant?->id ?? 0;

        return Affectation::where('enseignant_id', $ensId)->pluck('classe_id')
            ->merge(Classe::where('titulaire_id', $ensId)->pluck('id'))
            ->unique()->values();
    }

    private function nonLus(User $user): int
    {
        return MessageRecipient::where('user_id', $user->id)
            ->whereNull('read_at')->whereNull('hidden_at')
            ->whereHas('message', fn ($q) => $q->where('statut', '!=', 'brouillon'))
            ->count();
    }
}