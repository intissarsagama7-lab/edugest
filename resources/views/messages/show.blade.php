@extends('layouts.app')

@section('title', $message->objet)

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 850px">
    <div class="card-header bg-white">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
                <div class="fw-semibold">De : {{ $message->sender->name }} <span class="text-muted small">({{ $message->sender->role_label }})</span></div>
                <div class="small text-muted">À : {{ $message->recipients->map(fn ($r) => $r->user->name)->join(', ') }}</div>
                @if ($message->eleve)
                    <div class="small text-muted">Élève concerné : {{ $message->eleve->prenom }} {{ $message->eleve->nom }}</div>
                @endif
            </div>
            <div class="text-end small text-muted">
                {{ $message->sent_at?->format('d/m/Y à H:i') }}
                @if ($message->categorie === 'reclamation')
                    <div><span class="badge {{ $message->statut === 'traite' ? 'text-bg-success' : 'text-bg-warning' }}">
                        Réclamation{{ $message->statut === 'traite' ? ' traitée' : ' en attente' }}</span></div>
                @endif
            </div>
        </div>
    </div>
    <div class="card-body">
        <div style="white-space: pre-line">{!! preg_replace('~(https?://\S+)~', '<a href="$1">$1</a>', e($message->corps)) !!}</div>
    </div>

    @if ($estAuteur)
        <div class="card-footer bg-white small text-muted">
            <i class="bi bi-check2-all"></i> Lu par :
            {{ $message->recipients->whereNotNull('read_at')->map(fn ($r) => $r->user->name . ' (' . $r->read_at->format('d/m H:i') . ')')->join(', ') ?: 'personne pour le moment' }}
        </div>
    @endif
</div>

<div class="d-flex gap-2 mt-3 flex-wrap">
    <a href="{{ route('messages.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
    @if ($recipient)
        <a href="{{ route('messages.create', ['repondre' => $message->id]) }}" class="btn btn-primary"><i class="bi bi-reply"></i> Répondre</a>
        @if ($message->categorie === 'reclamation' && $message->statut !== 'traite' && auth()->user()->hasRole('admin', 'directeur'))
            <form method="POST" action="{{ route('messages.traiter', $message) }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-success"><i class="bi bi-check-circle"></i> Marquer comme traitée</button>
            </form>
        @endif
        <form method="POST" action="{{ route('messages.destroy', $message) }}"
              onsubmit="return confirm('Retirer ce message de votre boîte ?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger"><i class="bi bi-trash"></i> Supprimer de ma boîte</button>
        </form>
    @endif
</div>
@endsection