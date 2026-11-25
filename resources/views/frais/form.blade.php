@extends('layouts.app')

@section('title', $frais->exists ? 'Modifier le frais' : 'Ajouter un frais')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 650px">
    <div class="card-body p-4">
        <form method="POST" action="{{ $frais->exists ? route('frais.update', $frais) : route('frais.store') }}">
            @csrf
            @if ($frais->exists) @method('PUT') @endif

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Niveau <span class="text-danger">*</span></label>
                    <select name="niveau" class="form-select @error('niveau') is-invalid @enderror" required>
                        <option value="">— Choisir —</option>
                        @foreach ($niveaux as $code => $label)
                            <option value="{{ $code }}" @selected(old('niveau', $frais->niveau) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('niveau')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select">
                        @foreach ($types as $code => $label)
                            <option value="{{ $code }}" @selected(old('type', $frais->type) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Libellé <span class="text-danger">*</span></label>
                    <input type="text" name="libelle" value="{{ old('libelle', $frais->libelle) }}"
                           class="form-control @error('libelle') is-invalid @enderror" placeholder="Ex. Tranche 1 (septembre)" required>
                    @error('libelle')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Montant (DT) <span class="text-danger">*</span></label>
                    <input type="number" name="montant" step="0.001" min="0.001"
                           value="{{ old('montant', $frais->montant) }}"
                           class="form-control @error('montant') is-invalid @enderror" required>
                    @error('montant')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Échéance</label>
                    <input type="date" name="echeance" value="{{ old('echeance', $frais->echeance?->format('Y-m-d')) }}" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Année scolaire</label>
                    <input type="text" name="annee_scolaire" value="{{ old('annee_scolaire', $frais->annee_scolaire) }}"
                           class="form-control @error('annee_scolaire') is-invalid @enderror" required>
                    @error('annee_scolaire')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $frais->exists ? 'Enregistrer' : 'Ajouter' }}</button>
                <a href="{{ route('frais.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection