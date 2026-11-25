@extends('layouts.app')

@section('title', 'Évaluations')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2">
        <select name="classe_id" class="form-select" onchange="this.form.submit()">
            <option value="">Toutes les classes</option>
            @foreach ($classes as $c)
                <option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->niveau }} {{ $c->section }}</option>
            @endforeach
        </select>
        <select name="trimestre" class="form-select" onchange="this.form.submit()">
            <option value="">Tous les trimestres</option>
            @foreach ([1, 2, 3] as $t)
                <option value="{{ $t }}" @selected(request('trimestre') == $t)>Trimestre {{ $t }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('evaluations.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Nouvelle évaluation
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Évaluation</th>
                    <th>Classe</th>
                    <th>Matière</th>
                    <th>Trim.</th>
                    <th>Barème</th>
                    <th>Notes saisies</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($evaluations as $ev)
                    <tr>
                        <td>{{ $ev->date_eval?->format('d/m/Y') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $ev->titre }}</div>
                            <small class="badge {{ $ev->type === 'examen' ? 'text-bg-danger' : 'text-bg-info' }}">
                                {{ $ev->type === 'examen' ? 'Examen' : 'Contrôle' }}
                            </small>
                        </td>
                        <td>{{ $ev->classe->niveau }} {{ $ev->classe->section }}</td>
                        <td>{{ $ev->matiere->nom }}</td>
                        <td>T{{ $ev->trimestre }}</td>
                        <td>/{{ rtrim(rtrim($ev->bareme, '0'), '.') }}</td>
                        <td><span class="badge text-bg-light border">{{ $ev->notes_count }}</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('evaluations.notes', $ev) }}" class="btn btn-sm btn-success">
                                <i class="bi bi-pencil-square"></i> Notes
                            </a>
                            <a href="{{ route('evaluations.edit', $ev) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('evaluations.destroy', $ev) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer cette évaluation ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Aucune évaluation.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $evaluations->links('pagination::bootstrap-5') }}</div>
@endsection