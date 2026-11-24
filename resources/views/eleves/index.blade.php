@extends('layouts.app')

@section('title', 'Élèves')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2 flex-wrap">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" style="width: 220px"
               placeholder="Nom, prénom ou matricule">
        <select name="classe_id" class="form-select" style="width: auto" onchange="this.form.submit()">
            <option value="">Toutes les classes</option>
            @foreach ($classes as $c)
                <option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->niveau }} {{ $c->section }}</option>
            @endforeach
        </select>
        <select name="statut" class="form-select" style="width: auto" onchange="this.form.submit()">
            <option value="tous" @selected($statut === 'tous')>Tous les statuts</option>
            @foreach ($statuts as $code => $label)
                <option value="{{ $code }}" @selected($statut === $code)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
    <a href="{{ route('eleves.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Inscrire un élève
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Élève</th>
                    <th>Matricule</th>
                    <th>Classe</th>
                    <th>Âge</th>
                    <th>Parent(s)</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($eleves as $eleve)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($eleve->photo_path)
                                    <img src="{{ asset('storage/' . $eleve->photo_path) }}" class="rounded-circle object-fit-cover" width="36" height="36" alt="">
                                @else
                                    <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center fw-semibold" style="width:36px;height:36px">
                                        {{ mb_substr($eleve->prenom, 0, 1) }}{{ mb_substr($eleve->nom, 0, 1) }}
                                    </span>
                                @endif
                                <div>
                                    <div class="fw-semibold">{{ $eleve->nom }} {{ $eleve->prenom }}</div>
                                    <small class="text-muted">{{ $eleve->sexe === 'F' ? 'Fille' : 'Garçon' }}</small>
                                </div>
                            </div>
                        </td>
                        <td><code>{{ $eleve->matricule }}</code></td>
                        <td>{{ $eleve->classe ? $eleve->classe->niveau . ' ' . $eleve->classe->section : '—' }}</td>
                        <td>{{ $eleve->date_naissance?->age }} ans</td>
                        <td>
                            @foreach ($eleve->parents as $p)
                                <div class="small">{{ $p->name }} <span class="text-muted">({{ $p->pivot->lien }})</span></div>
                            @endforeach
                        </td>
                        <td>
                            @php $badge = ['actif' => 'success', 'abandon' => 'danger', 'transfere' => 'warning', 'diplome' => 'info'][$eleve->statut] ?? 'secondary'; @endphp
                            <span class="badge text-bg-{{ $badge }}">{{ $statuts[$eleve->statut] ?? $eleve->statut }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('eleves.edit', $eleve) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" action="{{ route('eleves.destroy', $eleve) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer {{ $eleve->prenom }} {{ $eleve->nom }} ?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Aucun élève trouvé.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $eleves->links('pagination::bootstrap-5') }}</div>
@endsection