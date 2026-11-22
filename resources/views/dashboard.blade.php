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
@endsection
