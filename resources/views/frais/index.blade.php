@extends('layouts.app')

@section('title', 'Grille tarifaire ' . $annee)

@section('content')
@php $dt = fn ($v) => \App\Services\FinanceService::dt($v); @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">Frais scolaires par niveau pour l'année {{ $annee }}.</p>
    <a href="{{ route('frais.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter un frais</a>
</div>

@forelse ($frais as $niveau => $lignes)
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between">
            <span class="fw-semibold">{{ $niveaux[$niveau] ?? $niveau }}</span>
            <span>Total annuel : <strong>{{ $dt($lignes->sum('montant')) }}</strong></span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Libellé</th><th>Type</th><th>Montant</th><th>Échéance</th><th>Paiements</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @foreach ($lignes as $f)
                        <tr>
                            <td class="fw-semibold">{{ $f->libelle }}</td>
                            <td>{{ $types[$f->type] ?? $f->type }}</td>
                            <td>{{ $dt($f->montant) }}</td>
                            <td>
                                {{ $f->echeance?->format('d/m/Y') ?? '—' }}
                                @if ($f->echeance?->isPast()) <span class="badge text-bg-warning">échue</span> @endif
                            </td>
                            <td>{{ $f->paiements_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('frais.edit', $f) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('frais.destroy', $f) }}" class="d-inline"
                                      onsubmit="return confirm('Supprimer ce frais ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="alert alert-info">Aucun frais défini pour {{ $annee }}. Commencez par ajouter les frais de chaque niveau.</div>
@endforelse
@endsection