@extends('layouts.app')

@section('title', $enseignant->exists ? 'Modifier l\'enseignant' : 'Ajouter un enseignant')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 750px">
    <div class="card-body p-4">
        <form method="POST"
              action="{{ $enseignant->exists ? route('enseignants.update', $enseignant) : route('enseignants.store') }}">
            @csrf
            @if ($enseignant->exists) @method('PUT') @endif

            <h2 class="h6 text-muted mb-3">Compte utilisateur</h2>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nom complet <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $enseignant->user?->name) }}"
                           class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">E-mail (identifiant) <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $enseignant->user?->email) }}"
                           class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Téléphone</label>
                    <input type="text" name="telephone" value="{{ old('telephone', $enseignant->user?->telephone) }}" class="form-control">
                </div>
                @if ($enseignant->exists)
                    <div class="col-md-6 mb-3 d-flex align-items-end">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="actif" value="1" id="actif"
                                   @checked(old('actif', $enseignant->user->actif))>
                            <label class="form-check-label" for="actif">Compte actif (peut se connecter)</label>
                        </div>
                    </div>
                @endif
            </div>

            <h2 class="h6 text-muted mb-3 mt-2">Profil enseignant</h2>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Spécialité</label>
                    <input type="text" name="specialite" value="{{ old('specialite', $enseignant->specialite) }}"
                           class="form-control" placeholder="Ex. Mathématiques">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Charge max (h / semaine) <span class="text-danger">*</span></label>
                    <input type="number" name="heures_max" min="1" max="40"
                           value="{{ old('heures_max', $enseignant->heures_max) }}"
                           class="form-control @error('heures_max') is-invalid @enderror" required>
                    @error('heures_max')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Date d'embauche</label>
                    <input type="date" name="date_embauche"
                           value="{{ old('date_embauche', $enseignant->date_embauche?->format('Y-m-d')) }}" class="form-control">
                </div>
            </div>

            <div class="d-flex gap-2 mt-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $enseignant->exists ? 'Enregistrer' : 'Ajouter' }}</button>
                <a href="{{ route('enseignants.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection