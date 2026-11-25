@extends('layouts.app')

@section('title', $paiement->exists ? 'Corriger le paiement' : 'Enregistrer un paiement')

@section('content')
<div class="card border-0 shadow-sm" style="max-width: 700px">
    <div class="card-body p-4">
        <form method="POST" action="{{ $paiement->exists ? route('paiements.update', $paiement) : route('paiements.store') }}">
            @csrf
            @if ($paiement->exists) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label">Élève <span class="text-danger">*</span></label>
                <select name="eleve_id" id="eleve_id" class="form-select @error('eleve_id') is-invalid @enderror" required>
                    <option value="">— Choisir —</option>
                    @foreach ($eleves as $e)
                        <option value="{{ $e->id }}" data-niveau="{{ $e->classe?->niveau }}"
                                @selected(old('eleve_id', $paiement->eleve_id) == $e->id)>
                            {{ $e->nom }} {{ $e->prenom }} — {{ $e->classe ? $e->classe->niveau . ' ' . $e->classe->section : 'sans classe' }} ({{ $e->matricule }})
                        </option>
                    @endforeach
                </select>
                @error('eleve_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">Frais concerné</label>
                <select name="frais_id" id="frais_id" class="form-select @error('frais_id') is-invalid @enderror">
                    <option value="">— Paiement libre —</option>
                    @foreach ($frais as $f)
                        <option value="{{ $f->id }}" data-niveau="{{ $f->niveau }}" data-montant="{{ $f->montant }}"
                                @selected(old('frais_id', $paiement->frais_id) == $f->id)>
                            {{ $f->niveau }} — {{ $f->libelle }} ({{ \App\Services\FinanceService::dt($f->montant) }})
                        </option>
                    @endforeach
                </select>
                @error('frais_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Montant (DT) <span class="text-danger">*</span></label>
                    <input type="number" name="montant" id="montant" step="0.001" min="0.001"
                           value="{{ old('montant', $paiement->montant) }}"
                           class="form-control @error('montant') is-invalid @enderror" required>
                    @error('montant')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" name="date_paiement"
                           value="{{ old('date_paiement', $paiement->date_paiement?->format('Y-m-d')) }}"
                           class="form-control @error('date_paiement') is-invalid @enderror" required>
                    @error('date_paiement')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Mode <span class="text-danger">*</span></label>
                    <select name="mode" class="form-select">
                        @foreach ($modes as $code => $label)
                            <option value="{{ $code }}" @selected(old('mode', $paiement->mode) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Référence (n° chèque, virement...)</label>
                    <input type="text" name="reference" value="{{ old('reference', $paiement->reference) }}" class="form-control">
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $paiement->exists ? 'Enregistrer la correction' : 'Enregistrer le paiement' }}</button>
                <a href="{{ route('paiements.index') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const selEleve = document.getElementById('eleve_id');
    const selFrais = document.getElementById('frais_id');
    const montant  = document.getElementById('montant');

    // N'afficher que les frais du niveau de l'élève
    function filtrerFrais() {
        const niveau = selEleve.selectedOptions[0]?.dataset.niveau;
        [...selFrais.options].forEach(o => {
            if (!o.value) return;
            o.hidden = niveau && o.dataset.niveau !== niveau;
        });
        if (selFrais.selectedOptions[0]?.hidden) selFrais.value = '';
    }
    selEleve.addEventListener('change', filtrerFrais);
    filtrerFrais();

    // Pré-remplir le montant du frais choisi
    selFrais.addEventListener('change', () => {
        const m = selFrais.selectedOptions[0]?.dataset.montant;
        if (m) montant.value = m;
    });
</script>
@endpush