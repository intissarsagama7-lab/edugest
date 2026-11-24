@extends('layouts.app')

@section('title', $salle->exists ? 'Modifier la salle' : 'Ajouter une salle')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 600px">
    <div class="card-body p-4">
        <form method="POST"
              action="{{ $salle->exists ? route('salles.update', $salle) : route('salles.store') }}">
            @csrf
            @if ($salle->exists)
                @method('PUT')
            @endif

            <div class="mb-3">
                <label for="nom" class="form-label">Nom de la salle <span class="text-danger">*</span></label>
                <input type="text" id="nom" name="nom" value="{{ old('nom', $salle->nom) }}"
                       class="form-control @error('nom') is-invalid @enderror"
                       placeholder="Ex. Salle 101" required>
                @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="capacite" class="form-label">Capacité (places) <span class="text-danger">*</span></label>
                <input type="number" id="capacite" name="capacite" min="1" max="200"
                       value="{{ old('capacite', $salle->capacite) }}"
                       class="form-control @error('capacite') is-invalid @enderror" required>
                @error('capacite')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-check form-switch mb-4">
                <input type="checkbox" id="disponible" name="disponible" value="1" class="form-check-input"
                       @checked(old('disponible', $salle->disponible))>
                <label for="disponible" class="form-check-label">Salle disponible</label>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> {{ $salle->exists ? 'Enregistrer' : 'Ajouter' }}
                </button>
                <a href="{{ route('salles.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection