@extends('layouts.app')

@section('title', 'Bulletins')

@section('content')
@if ($classes->isNotEmpty())
    <form method="GET" class="mb-3" style="max-width: 300px">
        <select name="classe_id" class="form-select" onchange="this.form.submit()">
            <option value="">Toutes les classes</option>
            @foreach ($classes as $c)
                <option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->niveau }} {{ $c->section }}</option>
            @endforeach
        </select>
    </form>
@endif

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Élève</th><th>Classe</th><th class="text-end">Bulletins</th></tr>
            </thead>
            <tbody>
                @forelse ($eleves as $e)
                    <tr>
                        <td class="fw-semibold">{{ $e->nom }} {{ $e->prenom }}</td>
                        <td>{{ $e->classe ? $e->classe->niveau . ' ' . $e->classe->section : '—' }}</td>
                        <td class="text-end text-nowrap">
                            @if ($e->classe)
                                @foreach ([1, 2, 3] as $t)
                                    <a href="{{ route('bulletins.show', [$e, $t]) }}" class="btn btn-sm btn-outline-primary">T{{ $t }}</a>
                                @endforeach
                            @else
                                <span class="text-muted small">Non affecté à une classe</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">Aucun élève.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection