@extends('layouts.app')

@section('title', $enseignant->user->name)

@section('content')
<div class="row g-3">
    {{-- Fiche --}}
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-1">{{ $enseignant->user->name }}</h2>
                <p class="text-muted mb-3">{{ $enseignant->specialite ?? 'Spécialité non renseignée' }}</p>
                <dl class="row small mb-0">
                    <dt class="col-5">E-mail</dt><dd class="col-7">{{ $enseignant->user->email }}</dd>
                    <dt class="col-5">Téléphone</dt><dd class="col-7">{{ $enseignant->user->telephone ?? '—' }}</dd>
                    <dt class="col-5">Embauche</dt><dd class="col-7">{{ $enseignant->date_embauche?->format('d/m/Y') ?? '—' }}</dd>
                    <dt class="col-5">Charge max</dt><dd class="col-7">{{ $enseignant->heures_max }} h / semaine</dd>
                    <dt class="col-5">Titulaire de</dt>
                    <dd class="col-7">
                        @forelse ($titulaireDe as $c)
                            {{ $c->niveau }} {{ $c->section }}@if (! $loop->last), @endif
                        @empty — @endforelse
                    </dd>
                </dl>
                <a href="{{ route('enseignants.edit', $enseignant) }}" class="btn btn-sm btn-outline-primary mt-3">
                    <i class="bi bi-pencil"></i> Modifier
                </a>
            </div>
        </div>
    </div>

    {{-- Affectations --}}
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-diagram-3 me-1"></i> Affectations {{ $annee }}
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('affectations.store', $enseignant) }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-5">
                        <select name="classe_id" id="classe_id" class="form-select" required>
                            <option value="">— Classe —</option>
                            @foreach ($classes as $c)
                                <option value="{{ $c->id }}" data-niveau="{{ $c->niveau }}">{{ $c->niveau }} {{ $c->section }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <select name="matiere_id" id="matiere_id" class="form-select" required>
                            <option value="">— Matière —</option>
                            @foreach ($matieres as $m)
                                <option value="{{ $m->id }}" data-niveau="{{ $m->niveau }}">{{ $m->nom }} ({{ $m->niveau }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Affecter</button>
                    </div>
                </form>

                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Classe</th><th>Matière</th><th>Coef.</th><th class="text-end"></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($enseignant->affectations as $a)
                            <tr>
                                <td>{{ $a->classe->niveau }} {{ $a->classe->section }}</td>
                                <td>{{ $a->matiere->nom }}</td>
                                <td>{{ rtrim(rtrim($a->matiere->coefficient, '0'), '.') }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('affectations.destroy', $a) }}"
                                          onsubmit="return confirm('Retirer cette affectation ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i> Retirer</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Aucune affectation pour {{ $annee }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // N'afficher que les matières du niveau de la classe choisie
    const selClasse = document.getElementById('classe_id');
    const selMatiere = document.getElementById('matiere_id');
    selClasse.addEventListener('change', () => {
        const niveau = selClasse.selectedOptions[0]?.dataset.niveau;
        selMatiere.value = '';
        [...selMatiere.options].forEach(o => {
            if (!o.value) return;
            o.hidden = niveau && o.dataset.niveau !== niveau;
        });
    });
</script>
@endpush