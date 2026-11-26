@extends('layouts.app')

@section('title', 'Emploi du temps')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="d-flex gap-2 flex-wrap">
        @if ($classes->isNotEmpty())
            <form method="GET">
                <select name="classe_id" class="form-select" onchange="this.form.submit()">
                    @foreach ($classes as $c)
                        <option value="{{ $c->id }}" @selected(request('classe_id', $classes->first()->id) == $c->id && ! request('enseignant_id'))>
                            Classe {{ $c->niveau }} {{ $c->section }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
        @if ($enseignants->isNotEmpty())
            <form method="GET">
                <select name="enseignant_id" class="form-select" onchange="this.form.submit()">
                    <option value="">— Voir par enseignant —</option>
                    @foreach ($enseignants as $e)
                        <option value="{{ $e->id }}" @selected(request('enseignant_id') == $e->id)>{{ $e->user->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>
    @if ($peutGerer)
        <a href="{{ route('creneaux.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter un créneau</a>
    @endif
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h6 mb-0">{{ $titre }}</h2>
    <span class="badge text-bg-light border">{{ rtrim(rtrim(number_format($totalHeures, 2, ',', ''), '0'), ',') }} h / semaine</span>
</div>

<div class="row g-2">
    @foreach ($jours as $num => $jour)
        <div class="col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold text-center">{{ $jour }}</div>
                <div class="card-body p-2 d-flex flex-column gap-2">
                    @forelse ($creneaux->get($num, collect()) as $c)
                        <div class="border rounded p-2 small bg-primary-subtle">
                            <div class="fw-semibold">{{ substr($c->heure_debut, 0, 5) }} – {{ substr($c->heure_fin, 0, 5) }}</div>
                            <div>{{ $c->matiere->nom }}</div>
                            <div class="text-muted">
                                @if (request('enseignant_id') || auth()->user()->hasRole('enseignant'))
                                    {{ $c->classe->niveau }} {{ $c->classe->section }}
                                @else
                                    {{ $c->enseignant->user->name }}
                                @endif
                            </div>
                            @if ($c->salle)<div class="text-muted"><i class="bi bi-door-open"></i> {{ $c->salle->nom }}</div>@endif
                            @if ($peutGerer)
                                <div class="mt-1 d-flex gap-1">
                                    <a href="{{ route('creneaux.edit', $c) }}" class="btn btn-sm btn-outline-primary py-0"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('creneaux.destroy', $c) }}" onsubmit="return confirm('Supprimer ce créneau ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center text-muted small py-3">—</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection