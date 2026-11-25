@extends('layouts.app')

@section('title', 'Messagerie')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <ul class="nav nav-pills">
        <li class="nav-item">
            <a class="nav-link {{ $boite === 'reception' ? 'active' : '' }}" href="{{ route('messages.index') }}">
                <i class="bi bi-inbox"></i> Réception
                @if ($compteurs['nonLus'] > 0)<span class="badge text-bg-danger ms-1">{{ $compteurs['nonLus'] }}</span>@endif
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $boite === 'envoyes' ? 'active' : '' }}" href="{{ route('messages.index', ['boite' => 'envoyes']) }}">
                <i class="bi bi-send"></i> Envoyés
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $boite === 'brouillons' ? 'active' : '' }}" href="{{ route('messages.index', ['boite' => 'brouillons']) }}">
                <i class="bi bi-pencil"></i> Brouillons
                @if ($compteurs['brouillons'] > 0)<span class="badge text-bg-secondary ms-1">{{ $compteurs['brouillons'] }}</span>@endif
            </a>
        </li>
    </ul>
    <a href="{{ route('messages.create') }}" class="btn btn-primary"><i class="bi bi-pencil-square"></i> Nouveau message</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="list-group list-group-flush">
        @forelse ($items as $item)
            @php
                $msg   = $boite === 'reception' ? $item->message : $item;
                $nonLu = $boite === 'reception' && ! $item->read_at;
                $lien  = $boite === 'brouillons' ? route('messages.edit', $msg) : route('messages.show', $msg);
            @endphp
            <a href="{{ $lien }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-start {{ $nonLu ? 'bg-primary-subtle' : '' }}">
                <div class="me-3">
                    <div class="{{ $nonLu ? 'fw-bold' : 'fw-semibold' }}">
                        @if ($nonLu)<i class="bi bi-circle-fill text-primary small me-1"></i>@endif
                        {{ $msg->objet }}
                        @if ($msg->categorie === 'reclamation')
                            <span class="badge {{ $msg->statut === 'traite' ? 'text-bg-success' : 'text-bg-warning' }}">
                                Réclamation{{ $msg->statut === 'traite' ? ' traitée' : '' }}
                            </span>
                        @elseif ($msg->categorie === 'systeme')
                            <span class="badge text-bg-info">Automatique</span>
                        @endif
                    </div>
                    <small class="text-muted">
                        @if ($boite === 'reception')
                            De : {{ $msg->sender->name }}
                        @else
                            À : {{ $msg->recipients->map(fn ($r) => $r->user->name)->join(', ') ?: '—' }}
                        @endif
                        @if ($msg->eleve) · Élève : {{ $msg->eleve->prenom }} {{ $msg->eleve->nom }} @endif
                    </small>
                </div>
                <small class="text-muted text-nowrap">
                    {{ ($msg->sent_at ?? $msg->updated_at)->format('d/m/Y H:i') }}
                </small>
            </a>
        @empty
            <div class="list-group-item text-center text-muted py-4">Aucun message.</div>
        @endforelse
    </div>
</div>

<div class="mt-3">{{ $items->links('pagination::bootstrap-5') }}</div>
@endsection