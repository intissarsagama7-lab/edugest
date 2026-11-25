@extends('layouts.app')

@section('title', 'Paiements ' . $annee)

@section('content')
@php $dt = fn ($v) => \App\Services\FinanceService::dt($v); @endphp

@forelse ($enfants as $e)
    @php $s = $e->situation; $taux = $s['du'] > 0 ? round($s['paye'] / $s['du'] * 100) : 0; @endphp
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            {{ $e->prenom }} {{ $e->nom }} — {{ $e->classe ? $e->classe->niveau . ' ' . $e->classe->section : 'sans classe' }}
        </div>
        <div class="card-body">
            <div class="row text-center g-3 mb-3">
                <div class="col-6 col-md-3"><div class="text-muted small">Total dû</div><div class="fw-semibold">{{ $dt($s['du']) }}</div></div>
                <div class="col-6 col-md-3"><div class="text-muted small">Payé</div><div class="fw-semibold text-success">{{ $dt($s['paye']) }}</div></div>
                <div class="col-6 col-md-3"><div class="text-muted small">Reste à payer</div><div class="fw-semibold">{{ $dt($s['reste']) }}</div></div>
                <div class="col-6 col-md-3"><div class="text-muted small">En retard</div>
                    <div class="fw-semibold {{ $s['retard'] > 0 ? 'text-danger' : 'text-success' }}">{{ $dt($s['retard']) }}</div></div>
            </div>
            <div class="progress mb-3" style="height: 8px"><div class="progress-bar bg-success" style="width: {{ min($taux, 100) }}%"></div></div>
            @if ($s['retard'] > 0)
                <div class="alert alert-warning py-2"><i class="bi bi-exclamation-triangle"></i> Un montant de {{ $dt($s['retard']) }} est arrivé à échéance.</div>
            @endif

            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Date</th><th>Objet</th><th>Mode</th><th class="text-end">Montant</th><th class="text-end">Reçu</th></tr></thead>
                <tbody>
                    @forelse ($e->mesPaiements as $p)
                        <tr>
                            <td>{{ $p->date_paiement->format('d/m/Y') }}</td>
                            <td>{{ $p->frais?->libelle ?? 'Paiement' }}</td>
                            <td>{{ $modes[$p->mode] ?? $p->mode }}</td>
                            <td class="text-end">{{ $dt($p->montant) }}</td>
                            <td class="text-end"><a href="{{ route('paiements.recu', $p) }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Aucun paiement pour cette année.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="alert alert-info">Aucun enfant associé à votre compte.</div>
@endforelse
@endsection