@extends('layouts.app')

@section('title', 'Absences de mes enfants')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Date</th><th>Enfant</th><th>Cours</th><th>Type</th><th style="min-width: 320px">Justification</th></tr>
            </thead>
            <tbody>
                @forelse ($absences as $a)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($a->date_abs)->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $a->eleve->prenom }}</td>
                        <td>{{ $a->creneau ? substr($a->creneau->heure_debut, 0, 5) . ' · ' . $a->creneau->matiere->nom : 'Journée' }}</td>
                        <td><span class="badge {{ $a->type === 'retard' ? 'text-bg-warning' : 'text-bg-danger' }}">{{ $a->type === 'retard' ? 'Retard' : 'Absence' }}</span></td>
                        <td>
                            @if ($a->justifiee)
                                <span class="text-success"><i class="bi bi-check-circle"></i> Justifiée : {{ $a->motif }}</span>
                            @else
                                <form method="POST" action="{{ route('absences.justifier', $a) }}" class="d-flex gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="motif" class="form-control form-control-sm" placeholder="Motif (ex. maladie)" required>
                                    <button class="btn btn-sm btn-success text-nowrap">Justifier</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucune absence. 👍</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection