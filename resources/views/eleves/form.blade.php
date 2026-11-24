@extends('layouts.app')

@section('title', $eleve->exists ? 'Dossier de ' . $eleve->nom_complet : 'Inscrire un élève')

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $eleve->exists ? route('eleves.update', $eleve) : route('eleves.store') }}">
    @csrf
    @if ($eleve->exists) @method('PUT') @endif

    <div class="row g-3">
        {{-- ===== Colonne gauche ===== --}}
        <div class="col-lg-8">

            {{-- Identité --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-person-vcard me-1"></i> État civil</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" value="{{ old('nom', $eleve->nom) }}"
                                   class="form-control @error('nom') is-invalid @enderror" required>
                            @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" value="{{ old('prenom', $eleve->prenom) }}"
                                   class="form-control @error('prenom') is-invalid @enderror" required>
                            @error('prenom')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Date de naissance <span class="text-danger">*</span></label>
                            <input type="date" name="date_naissance"
                                   value="{{ old('date_naissance', $eleve->date_naissance?->format('Y-m-d')) }}"
                                   class="form-control @error('date_naissance') is-invalid @enderror" required>
                            @error('date_naissance')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Sexe <span class="text-danger">*</span></label>
                            <select name="sexe" class="form-select" required>
                                <option value="M" @selected(old('sexe', $eleve->sexe) === 'M')>Garçon</option>
                                <option value="F" @selected(old('sexe', $eleve->sexe) === 'F')>Fille</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Ville d'origine</label>
                            <input type="text" name="ville_origine" value="{{ old('ville_origine', $eleve->ville_origine) }}"
                                   class="form-control" placeholder="Ex. Sousse">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Antécédents médicaux</label>
                            <textarea name="antecedents_medicaux" rows="2" class="form-control"
                                      placeholder="Allergies, traitements... (facultatif)">{{ old('antecedents_medicaux', $eleve->antecedents_medicaux) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Parent : seulement à la création --}}
            @unless ($eleve->exists)
                @php $mode = old('parent_mode', $parents->isEmpty() ? 'nouveau' : 'existant'); @endphp
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white fw-semibold"><i class="bi bi-people me-1"></i> Parent / tuteur</div>
                    <div class="card-body">
                        <div class="mb-3 d-flex gap-4">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="parent_mode" id="pm_existant" value="existant"
                                       @checked($mode === 'existant') @disabled($parents->isEmpty())>
                                <label class="form-check-label" for="pm_existant">Parent déjà inscrit (frère / sœur)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="parent_mode" id="pm_nouveau" value="nouveau"
                                       @checked($mode === 'nouveau')>
                                <label class="form-check-label" for="pm_nouveau">Nouveau parent</label>
                            </div>
                        </div>

                        <div id="bloc_existant" class="mb-3">
                            <select name="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                                <option value="">— Choisir le parent —</option>
                                @foreach ($parents as $p)
                                    <option value="{{ $p->id }}" @selected(old('parent_id') == $p->id)>{{ $p->name }} — {{ $p->email }}</option>
                                @endforeach
                            </select>
                            @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div id="bloc_nouveau" class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom complet du parent</label>
                                <input type="text" name="parent_nom" value="{{ old('parent_nom') }}"
                                       class="form-control @error('parent_nom') is-invalid @enderror">
                                @error('parent_nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">E-mail (identifiant de connexion)</label>
                                <input type="email" name="parent_email" value="{{ old('parent_email') }}"
                                       class="form-control @error('parent_email') is-invalid @enderror">
                                @error('parent_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Téléphone</label>
                                <input type="text" name="parent_telephone" value="{{ old('parent_telephone') }}" class="form-control">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Lien avec l'élève</label>
                            <select name="lien" class="form-select">
                                <option value="pere" @selected(old('lien') === 'pere')>Père</option>
                                <option value="mere" @selected(old('lien') === 'mere')>Mère</option>
                                <option value="tuteur" @selected(old('lien') === 'tuteur')>Tuteur</option>
                            </select>
                        </div>
                    </div>
                </div>
            @else
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white fw-semibold"><i class="bi bi-people me-1"></i> Parent(s) / tuteur(s)</div>
                    <ul class="list-group list-group-flush">
                        @forelse ($eleve->parents as $p)
                            <li class="list-group-item">{{ $p->name }} — {{ $p->email }} <span class="text-muted">({{ $p->pivot->lien }})</span></li>
                        @empty
                            <li class="list-group-item text-muted">Aucun parent associé.</li>
                        @endforelse
                    </ul>
                </div>
            @endunless
        </div>

        {{-- ===== Colonne droite ===== --}}
        <div class="col-lg-4">
            {{-- Scolarité --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-mortarboard me-1"></i> Scolarité</div>
                <div class="card-body">
                    @if ($eleve->exists)
                        <p class="small text-muted mb-3">Matricule : <code>{{ $eleve->matricule }}</code></p>
                    @endif

                    <div class="mb-3">
                        <label class="form-label">Classe</label>
                        <select name="classe_id" class="form-select @error('classe_id') is-invalid @enderror">
                            <option value="">— Non affecté —</option>
                            @foreach ($classes as $c)
                                @php $pleine = $c->eleves_count >= $c->capacite && $eleve->classe_id != $c->id; @endphp
                                <option value="{{ $c->id }}" @selected(old('classe_id', $eleve->classe_id) == $c->id) @disabled($pleine)>
                                    {{ $c->niveau }} {{ $c->section }} ({{ $c->eleves_count }}/{{ $c->capacite }}){{ $pleine ? ' — complète' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('classe_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @if ($eleve->exists)
                        <div class="mb-3">
                            <label class="form-label">Statut</label>
                            <select name="statut" class="form-select">
                                @foreach ($statuts as $code => $label)
                                    <option value="{{ $code }}" @selected(old('statut', $eleve->statut) === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label">Type d'inscription</label>
                            <select name="type_inscription" class="form-select">
                                <option value="nouvelle" @selected(old('type_inscription') === 'nouvelle')>Nouvelle inscription</option>
                                <option value="reinscription" @selected(old('type_inscription') === 'reinscription')>Réinscription</option>
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="form-label">Photo</label>
                        @if ($eleve->photo_path)
                            <div class="mb-2"><img src="{{ asset('storage/' . $eleve->photo_path) }}" class="rounded" width="80" alt=""></div>
                        @endif
                        <input type="file" name="photo" accept="image/*" class="form-control @error('photo') is-invalid @enderror">
                        @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- Compte élève : seulement à la création --}}
            @unless ($eleve->exists)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white fw-semibold"><i class="bi bi-key me-1"></i> Compte élève</div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="creer_compte_eleve" value="1" id="creer_compte_eleve"
                                   @checked(old('creer_compte_eleve'))>
                            <label class="form-check-label" for="creer_compte_eleve">Créer un compte de connexion</label>
                        </div>
                        <input type="email" name="eleve_email" value="{{ old('eleve_email') }}" placeholder="E-mail de l'élève"
                               class="form-control @error('eleve_email') is-invalid @enderror">
                        @error('eleve_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endunless

            <div class="d-grid gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $eleve->exists ? 'Enregistrer' : 'Inscrire' }}</button>
                <a href="{{ route('eleves.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    // Affiche le bloc "parent existant" ou "nouveau parent" selon le choix
    function majParent() {
        const choix = document.querySelector('input[name="parent_mode"]:checked');
        if (!choix) return;
        document.getElementById('bloc_existant').style.display = choix.value === 'existant' ? '' : 'none';
        document.getElementById('bloc_nouveau').style.display  = choix.value === 'nouveau'  ? '' : 'none';
    }
    document.querySelectorAll('input[name="parent_mode"]').forEach(r => r.addEventListener('change', majParent));
    majParent();
</script>
@endpush