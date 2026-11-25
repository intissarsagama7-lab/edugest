@extends('layouts.app')

@section('title', $message->exists ? 'Modifier le brouillon' : 'Nouveau message')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 850px">
    <div class="card-body p-4">
        <form method="POST" action="{{ $message->exists ? route('messages.update', $message) : route('messages.store') }}">
            @csrf
            @if ($message->exists) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label">Destinataire(s) <span class="text-danger">*</span></label>
                <select name="destinataires[]" multiple size="8"
                        class="form-select @error('destinataires') is-invalid @enderror @error('destinataires.*') is-invalid @enderror">
                    @foreach ($destinataires as $role => $users)
                        <optgroup label="{{ $roles[$role] ?? $role }}">
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected(in_array($u->id, (array) $selection))>{{ $u->name }} — {{ $u->email }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <div class="form-text">Maintenez <kbd>Ctrl</kbd> pour sélectionner plusieurs destinataires.</div>
                @error('destinataires')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @error('destinataires.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                @if ($eleves->isNotEmpty())
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Concerne l'élève</label>
                        <select name="eleve_id" class="form-select">
                            <option value="">— Aucun —</option>
                            @foreach ($eleves as $e)
                                <option value="{{ $e->id }}" @selected(old('eleve_id', $message->eleve_id) == $e->id)>{{ $e->prenom }} {{ $e->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if (auth()->user()->hasRole('parent'))
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Type</label>
                        <select name="categorie" class="form-select">
                            <option value="normal" @selected(old('categorie', $message->categorie) === 'normal')>Message</option>
                            <option value="reclamation" @selected(old('categorie', $message->categorie) === 'reclamation')>Réclamation / demande</option>
                        </select>
                    </div>
                @endif
            </div>

            <div class="mb-3">
                <label class="form-label">Objet <span class="text-danger">*</span></label>
                <input type="text" name="objet" value="{{ old('objet', $message->objet) }}"
                       class="form-control @error('objet') is-invalid @enderror" required>
                @error('objet')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Message <span class="text-danger">*</span></label>
                <textarea name="corps" rows="8" class="form-control @error('corps') is-invalid @enderror">{{ old('corps', $message->corps) }}</textarea>
                @error('corps')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="alert alert-light border small mb-3">
                <i class="bi bi-lock"></i> Une fois envoyé, un message ne peut plus être modifié ni supprimé.
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <button name="action" value="envoyer" class="btn btn-primary"><i class="bi bi-send"></i> Envoyer</button>
                <button name="action" value="brouillon" class="btn btn-outline-secondary"><i class="bi bi-save"></i> Enregistrer en brouillon</button>
                <a href="{{ route('messages.index') }}" class="btn btn-link">Annuler</a>
            </div>
        </form>

        @if ($message->exists)
            <form method="POST" action="{{ route('messages.destroy', $message) }}" class="mt-3"
                  onsubmit="return confirm('Supprimer ce brouillon ?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Supprimer le brouillon</button>
            </form>
        @endif
    </div>
</div>
@endsection