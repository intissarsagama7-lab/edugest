@extends('layouts.app')

@section('title', $matiere->exists ? 'Modifier la matière' : 'Ajouter une matière')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 600px">
    <div class="card-body p-4">
        <form method="POST"
              action="{{ $matiere->exists ? route('matieres.update', $matiere) : route('matieres.store') }}">
            @csrf
            @if ($matiere->exists) @method('PUT') @endif

            <div class="mb-3">
                <label for="nom" class="form-label">Nom de la matière <span class="text-danger">*</span></label>
                <input type="text" id="nom" name="nom" value="{{ old('nom', $matiere->nom) }}"
                       class="form-control @error('nom') is-invalid @enderror" placeholder="Ex. Mathématiques" required>
                @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="niveau" class="form-label">Niveau <span class="text-danger">*</span></label>
                    <select id="niveau" name="niveau" class="form-select @error('niveau') is-invalid @enderror" required>
                        <option value="">— Choisir —</option>
                        @foreach ($niveaux as $code => $label)
                            <option value="{{ $code }}" @selected(old('niveau', $matiere->niveau) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('niveau')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label for="coefficient" class="form-label">Coefficient <span class="text-danger">*</span></label>
                    <input type="number" id="coefficient" name="coefficient" step="0.5" min="0.5" max="10"
                           value="{{ old('coefficient', $matiere->coefficient) }}"
                           class="form-control @error('coefficient') is-invalid @enderror" required>
                    @error('coefficient')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="d-flex gap-2 mt-2">
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> {{ $matiere->exists ? 'Enregistrer' : 'Ajouter' }}
                </button>
                <a href="{{ route('matieres.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection