@extends('layouts.app')

@section('title', 'Classes')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2">
        <select name="annee" class="form-select" onchange="this.form.submit()">
            @foreach ($annees as $a)
                <option value="{{ $a }}" @selected($annee === $a)>{{ $a }}</option>
            @endforeach
        </select>
        <select name="niveau" class="form-select" onchange="this.form.submit()">
            <option value="">Tous les niveaux</option>
            @foreach ($niveaux as $code => $label)
                <option value="{{ $code }}" @selected(request('niveau') === $code)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('classes.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Ajouter une classe
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Classe</th>
                    <th>Niveau</th>
                    <th>Enseignant titulaire</th>
                    <th style="min-width: 220px">Effectif / Capacité</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($classes as $classe)
                    @php
                        $taux = $classe->capacite > 0 ? round($classe->eleves_count / $classe->capacite * 100) : 0;
                        $couleur = match (true) {
                            $taux > 100 => 'danger',
                            $taux >= 90 => 'warning',
                            $taux < 50  => 'secondary',
                            default     => 'success',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $niveaux[$classe->niveau] ?? $classe->niveau }} {{ $classe->section }}</td>
                        <td>{{ $classe->niveau }}</td>
                        <td>{{ $classe->titulaire?->user?->name ?? '—' }}</td>
                        <td>
                            <div class="d-flex justify-content-between small">
                                <span>{{ $classe->eleves_count }} / {{ $classe->capacite }}</span>
                                <span class="text-{{ $couleur }}">{{ $taux }} %</span>
                            </div>
                            <div class="progress" style="height: 6px">
                                <div class="progress-bar bg-{{ $couleur }}" style="width: {{ min($taux, 100) }}%"></div>
                            </div>
                            @if ($taux > 100)
                                <small class="text-danger"><i class="bi bi-exclamation-triangle"></i> Classe surchargée</small>
                            @elseif ($taux < 50)
                                <small class="text-muted"><i class="bi bi-info-circle"></i> Classe sous-remplie</small>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('classes.edit', $classe) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> Modifier
                            </a>
                            <form method="POST" action="{{ route('classes.destroy', $classe) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer la classe {{ $classe->niveau }} {{ $classe->section }} ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucune classe pour {{ $annee }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $classes->links('pagination::bootstrap-5') }}</div>
@endsection