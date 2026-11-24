@extends('layouts.app')

@section('title', $classe->exists ? 'Modifier la classe' : 'Ajouter une classe')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 700px">
    <div class="card-body p-4">
        <form method="POST"
              action="{{ $classe->exists ? route('classes.update', $classe) : route('classes.store') }}">
            @csrf
            @if ($classe->exists) @method('PUT') @endif

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="niveau" class="form-label">Niveau <span class="text-danger">*</span></label>
                    <select id="niveau" name="niveau" class="form-select @error('niveau') is-invalid @enderror" required>
                        <option value="">— Choisir —</option>
                        @foreach ($niveaux as $code => $label)
                            <option value="{{ $code }}" @selected(old('niveau', $classe->niveau) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('niveau')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="section" class="form-label">Section <span class="text-danger">*</span></label>
                    <input type="text" id="section" name="section" maxlength="10"
                           value="{{ old('section', $classe->section) }}"
                           class="form-control @error('section') is-invalid @enderror" placeholder="Ex. A" required>
                    @error('section')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="capacite" class="form-label">Capacité maximale <span class="text-danger">*</span></label>
                    <input type="number" id="capacite" name="capacite" min="1" max="60"
                           value="{{ old('capacite', $classe->capacite) }}"
                           class="form-control @error('capacite') is-invalid @enderror" required>
                    @error('capacite')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="annee_scolaire" class="form-label">Année scolaire <span class="text-danger">*</span></label>
                    <input type="text" id="annee_scolaire" name="annee_scolaire" placeholder="2026-2027"
                           value="{{ old('annee_scolaire', $classe->annee_scolaire) }}"
                           class="form-control @error('annee_scolaire') is-invalid @enderror" required>
                    @error('annee_scolaire')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mb-4">
                <label for="titulaire_id" class="form-label">Enseignant titulaire</label>
                <select id="titulaire_id" name="titulaire_id" class="form-select @error('titulaire_id') is-invalid @enderror">
                    <option value="">— Aucun —</option>
                    @foreach ($enseignants as $ens)
                        <option value="{{ $ens->id }}" @selected((string) old('titulaire_id', $classe->titulaire_id) === (string) $ens->id)>
                            {{ $ens->user->name }} @if ($ens->specialite) ({{ $ens->specialite }}) @endif
                        </option>
                    @endforeach
                </select>
                @error('titulaire_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> {{ $classe->exists ? 'Enregistrer' : 'Ajouter' }}
                </button>
                <a href="{{ route('classes.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection