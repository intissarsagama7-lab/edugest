@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
    <p class="text-muted">Bienvenue {{ $user->name }} — connecté en tant que <strong>{{ $user->role_label }}</strong>.</p>

    @if ($stats)
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card kpi shadow-sm"><div class="card-body">
                    <div class="text-muted small">Élèves actifs</div>
                    <div class="display-6">{{ $stats['eleves'] }}</div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card kpi shadow-sm"><div class="card-body">
                    <div class="text-muted small">Enseignants</div>
                    <div class="display-6">{{ $stats['enseignants'] }}</div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card kpi shadow-sm"><div class="card-body">
                    <div class="text-muted small">Classes ({{ $user->ecole->annee_scolaire_courante }})</div>
                    <div class="display-6">{{ $stats['classes'] }}</div>
                </div></div>
            </div>
        </div>
    @endif

    @if ($user->hasRole('parent'))
        <h2 class="h6 mt-4">Mes enfants</h2>
        <ul class="list-group">
            @forelse ($enfants as $e)
                <li class="list-group-item">{{ $e->prenom }} {{ $e->nom }} — {{ $e->classe?->niveau }} {{ $e->classe?->section }}</li>
            @empty
                <li class="list-group-item text-muted">Aucun enfant associé.</li>
            @endforelse
        </ul>
    @endif
        <h2 class="h6 mt-4 d-flex align-items-center gap-2">
        Derniers messages
        @if ($nonLus > 0)<span class="badge text-bg-danger">{{ $nonLus }} non lu(s)</span>@endif
    </h2>
    <div class="list-group shadow-sm">
        @forelse ($messages as $r)
            <details class="list-group-item">
                <summary class="d-flex justify-content-between" style="cursor: pointer">
                    <span>
                        @if (! $r->read_at)<i class="bi bi-circle-fill text-primary small me-1"></i>@endif
                        <strong>{{ $r->message->objet }}</strong>
                        <span class="text-muted small">— {{ $r->message->sender->name }}</span>
                    </span>
                    <small class="text-muted">{{ $r->message->sent_at?->format('d/m/Y H:i') }}</small>
                </summary>
                <div class="mt-2 small" style="white-space: pre-line">{!! preg_replace('~(https?://\S+)~', '<a href="$1">$1</a>', e($r->message->corps)) !!}</div>
            </details>
        @empty
            <div class="list-group-item text-muted">Aucun message.</div>
        @endforelse
    </div>
@endsection
