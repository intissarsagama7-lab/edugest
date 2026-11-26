@extends('layouts.app')

@section('title', 'Absences et retards')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card kpi shadow-sm"><div class="card-body">
        <div class="text-muted small">Absences</div><div class="fs-4 fw-semibold">{{ $stats['absences'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card kpi shadow-sm"><div class="card-body">
        <div class="text-muted small">Justifiées</div><div class="fs-4 fw-semibold text-success">{{ $stats['justifiees'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card kpi shadow-sm"><div class="card-body">
        <div class="text-muted small">Non justifiées</div><div class="fs-4 fw-semibold text-danger">{{ $stats['non_justifiees'] }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card kpi shadow-sm"><div class="card-body">
        <div class="text-muted small">Retards</div><div class="fs-4 fw-semibold text-warning">{{ $stats['retards'] }}</div></div></div></div>
</div>

@if ($repetitifs->isNotEmpty())
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Absences répétées (≥ 3 non justifiées)</div>
        @foreach ($repetitifs as $r)
            <span class="badge text-bg-danger me-1">{{ $r->eleve->prenom }} {{ $r->eleve->nom }} ({{ $r->eleve->classe?->niveau }} {{ $r->eleve->classe?->section }}) : {{ $r->nb }}</span>
        @endforeach
    </div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2">
        <select name="classe_id" class="form-select" onchange="this.form.submit()">
            <option value="">Toutes mes classes</option>
            @foreach ($classes as $c)
                <option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->niveau }} {{ $c->section }}</option>
            @endforeach
        </select>
        <select name="type" class="form-select" onchange="this.form.submit()">
            <option value="">Absences + retards</option>
            <option value="absence" @selected(request('type') === 'absence')>Absences</option>
            <option value="retard" @selected(request('type') === 'retard')>Retards</option>
        </select>
        <select name="justifiee" class="form-select" onchange="this.form.submit()">
            <option value="">Toutes</option>
            <option value="1" @selected(request('justifiee') === '1')>Justifiées</option>
            <option value="0" @selected(request('justifiee') === '0')>Non justifiées</option>
        </select>
    </form>
    <a href="{{ route('absences.appel') }}" class="btn btn-primary"><i class="bi bi-list-check"></i> Faire l'appel</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Élève</th><th>Classe</th><th>Cours</th><th>Type</th><th>Justification</th><th class="text-end"></th></tr>
            </thead>
            <tbody>
                @forelse ($absences as $a)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($a->date_abs)->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $a->eleve->nom }} {{ $a->eleve->prenom }}</td>
                        <td>{{ $a->eleve->classe?->niveau }} {{ $a->eleve->classe?->section }}</td>
                        <td>{{ $a->creneau ? substr($a->creneau->heure_debut, 0, 5) . ' · ' . $a->creneau->matiere->nom : 'Journée' }}</td>
                        <td><span class="badge {{ $a->type === 'retard' ? 'text-bg-warning' : 'text-bg-danger' }}">{{ $a->type === 'retard' ? 'Retard' : 'Absence' }}</span></td>
                        <td>
                            @if ($a->justifiee)
                                <span class="text-success"><i class="bi bi-check-circle"></i> {{ $a->motif }}</span>
                            @else
                                <span class="text-muted">Non justifiée</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if (auth()->user()->hasRole('admin', 'directeur'))
                                <form method="POST" action="{{ route('absences.destroy', $a) }}" onsubmit="return confirm('Supprimer cette absence ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Aucune absence enregistrée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $absences->links('pagination::bootstrap-5') }}</div>
@endsection