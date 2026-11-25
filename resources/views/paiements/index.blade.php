@extends('layouts.app')

@section('title', 'Paiements ' . $annee)

@section('content')
@php $dt = fn ($v) => \App\Services\FinanceService::dt($v); @endphp

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card kpi shadow-sm"><div class="card-body">
            <div class="text-muted small">Encaissé ce mois</div>
            <div class="fs-3 fw-semibold">{{ $dt($totalMois) }}</div>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card kpi shadow-sm"><div class="card-body">
            <div class="text-muted small">Encaissé sur l'année {{ $annee }}</div>
            <div class="fs-3 fw-semibold">{{ $dt($totalAnnee) }}</div>
        </div></div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Élève ou matricule">
        <select name="mode" class="form-select" onchange="this.form.submit()">
            <option value="">Tous les modes</option>
            @foreach ($modes as $code => $label)
                <option value="{{ $code }}" @selected(request('mode') === $code)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
    <a href="{{ route('paiements.create') }}" class="btn btn-primary"><i class="bi bi-cash-coin"></i> Enregistrer un paiement</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Élève</th><th>Classe</th><th>Objet</th><th>Mode</th><th class="text-end">Montant</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($paiements as $p)
                    <tr>
                        <td>{{ $p->date_paiement->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $p->eleve?->nom }} {{ $p->eleve?->prenom }}</td>
                        <td>{{ $p->eleve?->classe ? $p->eleve->classe->niveau . ' ' . $p->eleve->classe->section : '—' }}</td>
                        <td>{{ $p->frais?->libelle ?? 'Paiement libre' }}</td>
                        <td>{{ $modes[$p->mode] ?? $p->mode }}</td>
                        <td class="text-end fw-semibold">{{ $dt($p->montant) }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('paiements.recu', $p) }}" class="btn btn-sm btn-outline-danger" title="Reçu PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                            <a href="{{ route('paiements.edit', $p) }}" class="btn btn-sm btn-outline-primary" title="Corriger"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('paiements.destroy', $p) }}" class="d-inline"
                                  onsubmit="return confirm('Annuler ce paiement ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-secondary" title="Annuler"><i class="bi bi-x-circle"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Aucun paiement enregistré.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $paiements->links('pagination::bootstrap-5') }}</div>
@endsection