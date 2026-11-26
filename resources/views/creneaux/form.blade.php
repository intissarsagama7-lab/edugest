@extends('layouts.app')

@section('title', $creneau->exists ? 'Modifier le créneau' : 'Ajouter un créneau')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 700px">
    <div class="card-body p-4">

        @if ($errors->has('conflit'))
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon"></i> Conflit d'horaire détecté :</div>
                <ul class="mb-0">@foreach ($errors->get('conflit') as $c)<li>{{ $c }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ $creneau->exists ? route('creneaux.update', $creneau) : route('creneaux.store') }}">
            @csrf
            @if ($creneau->exists) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label">Classe — Matière — Enseignant <span class="text-danger">*</span></label>
                <select name="affectation_id" class="form-select @error('affectation_id') is-invalid @enderror" required>
                    <option value="">— Choisir —</option>
                    @foreach ($affectations as $a)
                        <option value="{{ $a->id }}" @selected(old('affectation_id', $affectationId) == $a->id)>
                            {{ $a->classe->niveau }} {{ $a->classe->section }} — {{ $a->matiere->nom }} — {{ $a->enseignant->user->name }}
                        </option>
                    @endforeach
                </select>
                @error('affectation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($affectations->isEmpty())
                    <div class="form-text text-danger">Aucune affectation : créez d'abord les affectations dans la fiche des enseignants.</div>
                @endif
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Jour <span class="text-danger">*</span></label>
                    <select name="jour" class="form-select">
                        @foreach ($jours as $num => $label)
                            <option value="{{ $num }}" @selected(old('jour', $creneau->jour) == $num)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Début <span class="text-danger">*</span></label>
                    <input type="time" name="heure_debut" value="{{ old('heure_debut', substr($creneau->heure_debut, 0, 5)) }}"
                           class="form-control @error('heure_debut') is-invalid @enderror" required>
                    @error('heure_debut')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Fin <span class="text-danger">*</span></label>
                    <input type="time" name="heure_fin" value="{{ old('heure_fin', substr($creneau->heure_fin, 0, 5)) }}"
                           class="form-control @error('heure_fin') is-invalid @enderror" required>
                    @error('heure_fin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Salle</label>
                    <select name="salle_id" class="form-select @error('salle_id') is-invalid @enderror">
                        <option value="">— Sans salle —</option>
                        @foreach ($salles as $s)
                            <option value="{{ $s->id }}" @selected(old('salle_id', $creneau->salle_id) == $s->id)>{{ $s->nom }} ({{ $s->capacite }} places)</option>
                        @endforeach
                    </select>
                    @error('salle_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $creneau->exists ? 'Enregistrer' : 'Ajouter' }}</button>
                <a href="{{ route('creneaux.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection