@extends('layouts.app')

@section('title', "Faire l'appel")

@section('content')
{{-- Choix classe / date / créneau --}}
<form method="GET" class="card border-0 shadow-sm mb-3">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small">Classe</label>
            <select name="classe_id" class="form-select" onchange="this.form.submit()">
                @foreach ($classes as $c)
                    <option value="{{ $c->id }}" @selected($classe?->id === $c->id)>{{ $c->niveau }} {{ $c->section }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small">Date</label>
            <input type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" class="form-control" onchange="this.form.submit()">
        </div>
        <div class="col-md-4">
            <label class="form-label small">Créneau</label>
            <select name="creneau_id" class="form-select" onchange="this.form.submit()">
                @forelse ($creneaux as $cr)
                    <option value="{{ $cr->id }}" @selected($creneauId === $cr->id)>
                        {{ substr($cr->heure_debut, 0, 5) }}–{{ substr($cr->heure_fin, 0, 5) }} · {{ $cr->matiere->nom }}
                    </option>
                @empty
                    <option value="">Journée entière (aucun cours prévu ce jour)</option>
                @endforelse
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <a href="{{ route('absences.index') }}" class="btn btn-outline-secondary">Liste</a>
        </div>
    </div>
</form>

@if (! $classe)
    <div class="alert alert-info">Aucune classe disponible pour faire l'appel.</div>
@else
<form method="POST" action="{{ route('absences.appel.save') }}">
    @csrf
    <input type="hidden" name="classe_id" value="{{ $classe->id }}">
    <input type="hidden" name="date" value="{{ $date }}">
    <input type="hidden" name="creneau_id" value="{{ $creneauId }}">

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>#</th><th>Élève</th><th class="text-center">Présent</th><th class="text-center">Absent</th><th class="text-center">Retard</th></tr>
                </thead>
                <tbody>
                    @forelse ($eleves as $i => $e)
                        @php $statut = $existantes[$e->id]->type ?? 'present'; @endphp
                        <tr>
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td class="fw-semibold">
                                {{ $e->nom }} {{ $e->prenom }}
                                @if (isset($existantes[$e->id]) && $existantes[$e->id]->justifiee)
                                    <span class="badge text-bg-success">justifiée</span>
                                @endif
                            </td>
                            @foreach (['present' => 'success', 'absence' => 'danger', 'retard' => 'warning'] as $val => $couleur)
                                <td class="text-center">
                                    <input type="radio" class="btn-check" name="statuts[{{ $e->id }}]" value="{{ $val }}"
                                           id="s{{ $e->id }}{{ $val }}" @checked($statut === $val)>
                                    <label class="btn btn-sm btn-outline-{{ $couleur }}" for="s{{ $e->id }}{{ $val }}">
                                        <i class="bi bi-{{ $val === 'present' ? 'check-lg' : ($val === 'absence' ? 'x-lg' : 'clock') }}"></i>
                                    </label>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Aucun élève actif dans cette classe.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Enregistrer l'appel</button>
    </div>
</form>
@endif
@endsection