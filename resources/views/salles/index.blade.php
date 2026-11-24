@extends('layouts.app')

@section('title', 'Salles')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Rechercher une salle...">
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
    <a href="{{ route('salles.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Ajouter une salle
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nom</th>
                    <th>Capacité</th>
                    <th>Disponibilité</th>
                    <th>Créneaux</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($salles as $salle)
                    <tr>
                        <td class="fw-semibold">{{ $salle->nom }}</td>
                        <td>{{ $salle->capacite }} places</td>
                        <td>
                            @if ($salle->disponible)
                                <span class="badge text-bg-success">Disponible</span>
                            @else
                                <span class="badge text-bg-secondary">Indisponible</span>
                            @endif
                        </td>
                        <td>{{ $salle->creneaux_count }}</td>
                        <td class="text-end">
                            <a href="{{ route('salles.edit', $salle) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> Modifier
                            </a>
                            <form method="POST" action="{{ route('salles.destroy', $salle) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer la salle {{ $salle->nom }} ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i> Supprimer
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Aucune salle enregistrée.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $salles->links('pagination::bootstrap-5') }}
</div>
@endsection