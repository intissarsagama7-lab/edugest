@extends('layouts.app')

@section('title', 'Saisie des notes')

@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap gap-4">
        <div><small class="text-muted d-block">Évaluation</small><strong>{{ $evaluation->titre }}</strong></div>
        <div><small class="text-muted d-block">Classe</small><strong>{{ $evaluation->classe->niveau }} {{ $evaluation->classe->section }}</strong></div>
        <div><small class="text-muted d-block">Matière</small><strong>{{ $evaluation->matiere->nom }}</strong></div>
        <div><small class="text-muted d-block">Trimestre</small><strong>T{{ $evaluation->trimestre }}</strong></div>
        <div><small class="text-muted d-block">Barème</small><strong>/{{ rtrim(rtrim($evaluation->bareme, '0'), '.') }}</strong></div>
        @if ($notes->isNotEmpty())
            <div><small class="text-muted d-block">Moyenne de la classe</small>
                <strong>{{ number_format($notes->avg('valeur'), 2, ',', ' ') }}</strong></div>
        @endif
    </div>
</div>

<form method="POST" action="{{ route('evaluations.notes.save', $evaluation) }}">
    @csrf
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>#</th><th>Élève</th><th>Matricule</th><th style="width: 160px">Note /{{ rtrim(rtrim($evaluation->bareme, '0'), '.') }}</th></tr>
                </thead>
                <tbody>
                    @forelse ($eleves as $i => $eleve)
                        @php $val = old("notes.{$eleve->id}", $notes[$eleve->id]->valeur ?? ''); @endphp
                        <tr>
                            <td class="text-muted">{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $eleve->nom }} {{ $eleve->prenom }}</td>
                            <td><code>{{ $eleve->matricule }}</code></td>
                            <td>
                                <input type="number" step="0.25" min="0" max="{{ $evaluation->bareme }}"
                                       name="notes[{{ $eleve->id }}]" value="{{ $val }}"
                                       class="form-control form-control-sm @error("notes.{$eleve->id}") is-invalid @enderror">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Aucun élève actif dans cette classe.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Enregistrer les notes</button>
        <a href="{{ route('evaluations.index') }}" class="btn btn-outline-secondary">Retour</a>
        <small class="text-muted align-self-center ms-2">Laisser une case vide = pas de note (absent, non évalué).</small>
    </div>
</form>
@endsection