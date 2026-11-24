@extends('layouts.app')

@section('title', 'Enseignants')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nom, e-mail, spécialité">
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
    <a href="{{ route('enseignants.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Ajouter un enseignant
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Enseignant</th>
                    <th>Spécialité</th>
                    <th>Téléphone</th>
                    <th>Affectations {{ $annee }}</th>
                    <th>Charge max</th>
                    <th>Compte</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($enseignants as $ens)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $ens->user->name }}</div>
                            <small class="text-muted">{{ $ens->user->email }}</small>
                        </td>
                        <td>{{ $ens->specialite ?? '—' }}</td>
                        <td>{{ $ens->user->telephone ?? '—' }}</td>
                        <td><span class="badge text-bg-light border">{{ $ens->affectations_count }}</span></td>
                        <td>{{ $ens->heures_max }} h / sem.</td>
                        <td>
                            @if ($ens->user->actif)
                                <span class="badge text-bg-success">Actif</span>
                            @else
                                <span class="badge text-bg-secondary">Désactivé</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('enseignants.show', $ens) }}" class="btn btn-sm btn-outline-secondary" title="Fiche et affectations">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('enseignants.edit', $ens) }}" class="btn btn-sm btn-outline-primary" title="Modifier">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" action="{{ route('enseignants.destroy', $ens) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer {{ $ens->user->name }} ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Aucun enseignant.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $enseignants->links('pagination::bootstrap-5') }}</div>
@endsection