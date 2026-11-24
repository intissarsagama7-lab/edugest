@extends('layouts.app')

@section('title', 'Matières')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Rechercher...">
        <select name="niveau" class="form-select">
            <option value="">Tous les niveaux</option>
            @foreach ($niveaux as $code => $label)
                <option value="{{ $code }}" @selected(request('niveau') === $code)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
    <a href="{{ route('matieres.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Ajouter une matière
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Matière</th>
                    <th>Niveau</th>
                    <th>Coefficient</th>
                    <th>Affectations</th>
                    <th>Évaluations</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($matieres as $matiere)
                    <tr>
                        <td class="fw-semibold">{{ $matiere->nom }}</td>
                        <td><span class="badge text-bg-light border">{{ $niveaux[$matiere->niveau] ?? $matiere->niveau }}</span></td>
                        <td>{{ rtrim(rtrim($matiere->coefficient, '0'), '.') }}</td>
                        <td>{{ $matiere->affectations_count }}</td>
                        <td>{{ $matiere->evaluations_count }}</td>
                        <td class="text-end">
                            <a href="{{ route('matieres.edit', $matiere) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> Modifier
                            </a>
                            <form method="POST" action="{{ route('matieres.destroy', $matiere) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer la matière {{ $matiere->nom }} ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Aucune matière enregistrée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $matieres->links('pagination::bootstrap-5') }}</div>
@endsection