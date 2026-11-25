@extends('layouts.app')

@section('title', "Bulletin T{$trimestre} — {$eleve->prenom} {$eleve->nom}")

@section('content')
<div class="d-flex gap-2 mb-3 flex-wrap">
    <a href="{{ route('bulletins.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
    @foreach ([1, 2, 3] as $t)
        <a href="{{ route('bulletins.show', [$eleve, $t]) }}"
           class="btn {{ $t === $trimestre ? 'btn-primary' : 'btn-outline-primary' }}">Trimestre {{ $t }}</a>
    @endforeach
    <a href="{{ route('bulletins.pdf', [$eleve, $trimestre]) }}" class="btn btn-danger ms-auto">
        <i class="bi bi-file-earmark-pdf"></i> Télécharger le PDF
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        @include('bulletins._contenu')
    </div>
</div>
@endsection