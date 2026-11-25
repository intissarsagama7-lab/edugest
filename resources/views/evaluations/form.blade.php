@extends('layouts.app')

@section('title', $evaluation->exists ? 'Modifier l\'évaluation' : 'Nouvelle évaluation')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 700px">
    <div class="card-body p-4">
        <form method="POST"
              action="{{ $evaluation->exists ? route('evaluations.update', $evaluation) : route('evaluations.store') }}">
            @csrf
            @if ($evaluation->exists) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label">Classe et matière <span class="text-danger">*</span></label>
                @if ($evaluation->exists)
                    <input type="text" class="form-control" disabled
                           value="{{ $evaluation->classe->niveau }} {{ $evaluation->classe->section }} — {{ $evaluation->matiere->nom }}">
                @else
                    <select name="affectation_id" class="form-select @error('affectation_id') is-invalid @enderror" required>
                        <option value="">— Choisir —</option>
                        @foreach ($affectations as $a)
                            <option value="{{ $a->id }}" @selected(old('affectation_id') == $a->id)>
                                {{ $a->classe->niveau }} {{ $a->classe->section }} — {{ $a->matiere->nom }}
                                @unless (auth()->user()->hasRole('enseignant')) ({{ $a->enseignant->user->name }}) @endunless
                            </option>
                        @endforeach
                    </select>
                    @error('affectation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($affectations->isEmpty())
                        <div class="form-text text-danger">Aucune affectation : demandez à l'administration de vous affecter une classe/matière.</div>
                    @endif
                @endif
            </div>

            <div class="mb-3">
                <label class="form-label">Titre <span class="text-danger">*</span></label>
                <input type="text" name="titre" value="{{ old('titre', $evaluation->titre) }}"
                       class="form-control @error('titre') is-invalid @enderror" placeholder="Ex. Contrôle n°1 — Fractions" required>
                @error('titre')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        @foreach ($types as $code => $label)
                            <option value="{{ $code }}" @selected(old('type', $evaluation->type) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Trimestre</label>
                    <select name="trimestre" class="form-select">
                        @foreach ([1, 2, 3] as $t)
                            <option value="{{ $t }}" @selected(old('trimestre', $evaluation->trimestre) == $t)>Trimestre {{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" name="date_eval" value="{{ old('date_eval', $evaluation->date_eval?->format('Y-m-d')) }}"
                           class="form-control @error('date_eval') is-invalid @enderror" required>
                    @error('date_eval')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Barème (noté sur)</label>
                    <input type="number" name="bareme" step="0.5" min="1" max="100"
                           value="{{ old('bareme', $evaluation->bareme) }}"
                           class="form-control @error('bareme') is-invalid @enderror" required>
                    @error('bareme')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $evaluation->exists ? 'Enregistrer' : 'Créer et saisir les notes' }}</button>
                <a href="{{ route('evaluations.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection