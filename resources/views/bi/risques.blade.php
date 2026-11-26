@extends('layouts.app')

@section('title', 'BI — Early Warning ' . $d['annee'])

@section('content')
@include('bi._nav')
@php
    $k = $d['kpi'];
    $f = fn ($v) => $v === null ? '—' : number_format($v, 2, ',', ' ');
    $couleur = ['critique' => 'danger', 'eleve' => 'warning', 'modere' => 'info'];
    $libelle = ['critique' => 'Critique', 'eleve' => 'Élevé', 'modere' => 'Modéré'];
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <p class="text-muted mb-0 small">
        Détection automatique sur l'année {{ $d['annee'] }} (trimestre {{ $d['trimestre'] ?? '—' }}) — {{ $k['total'] }} élèves analysés.
        Score de risque sur 100 = résultats (40) + baisse (20) + absences non justifiées (25) + impayés (15).
    </p>
    <form method="POST" action="{{ route('bi.risques.alertes') }}" onsubmit="return confirm('Envoyer une alerte au directeur et aux enseignants titulaires concernés ?')">
        @csrf
        <button class="btn btn-danger"><i class="bi bi-bell"></i> Générer les alertes ({{ $k['critique'] }} critiques)</button>
    </form>
</div>

<div class="row g-3 mb-3">
    @foreach ([
        ['Risque critique', $k['critique'], 'exclamation-octagon', 'danger'],
        ['Risque élevé', $k['eleve'], 'exclamation-triangle', 'warning'],
        ['Risque d\'échec (< 10)', $k['echec'], 'graph-down-arrow', 'danger'],
        ['Risque d\'abandon', $k['abandon'], 'door-open', 'danger'],
        ['Absences + baisse', $k['cumul'], 'arrow-down-up', 'warning'],
        ['Risque d\'impayé', $k['impaye'], 'cash-coin', 'secondary'],
    ] as [$label, $valeur, $icone, $c])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card kpi shadow-sm h-100 border-start border-4 border-{{ $c }}"><div class="card-body">
                <div class="text-muted small"><i class="bi bi-{{ $icone }} text-{{ $c }}"></i> {{ $label }}</div>
                <div class="fs-4 fw-semibold">{{ $valeur }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Répartition par niveau de risque</h2>
            <div style="height: 260px"><canvas id="chNiveaux"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Contribution des facteurs (élèves les plus à risque)</h2>
            <div style="height: 260px"><canvas id="chFacteurs"></canvas></div>
        </div></div>
    </div>
</div>

<div class="card kpi shadow-sm">
    <div class="card-body">
        <h2 class="h6">Élèves à surveiller <span class="badge text-bg-secondary">{{ $d['liste']->count() }}</span></h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Risque</th><th>Élève</th><th>Classe</th><th class="text-end">Moyenne</th><th class="text-end">Baisse</th>
                        <th class="text-end">Abs. NJ</th><th class="text-end">Impayé</th><th>Action recommandée</th></tr>
                </thead>
                <tbody>
                    @forelse ($d['liste'] as $l)
                        <tr>
                            <td style="min-width: 130px">
                                <span class="badge text-bg-{{ $couleur[$l['niveau']] }}">{{ $libelle[$l['niveau']] }}</span>
                                <div class="progress mt-1" style="height: 5px"><div class="progress-bar bg-{{ $couleur[$l['niveau']] }}" style="width: {{ $l['score'] }}%"></div></div>
                                <small class="text-muted">{{ $l['score'] }}/100</small>
                            </td>
                            <td class="fw-semibold">{{ $l['eleve']->prenom }} {{ $l['eleve']->nom }}
                                <div class="small text-muted fw-normal">{{ $l['eleve']->parents->first()?->name }} · {{ $l['eleve']->parents->first()?->telephone }}</div></td>
                            <td>{{ $l['eleve']->classe?->niveau }} {{ $l['eleve']->classe?->section }}</td>
                            <td class="text-end {{ ($l['moyenne'] ?? 20) < 10 ? 'text-danger fw-semibold' : '' }}">{{ $f($l['moyenne']) }}</td>
                            <td class="text-end">{!! ($l['baisse'] ?? 0) >= 1 ? '<span class="text-danger"><i class="bi bi-arrow-down"></i> ' . $f($l['baisse']) . '</span>' : '—' !!}</td>
                            <td class="text-end {{ $l['absences'] >= 3 ? 'text-danger fw-semibold' : '' }}">{{ $l['absences'] }}</td>
                            <td class="text-end">{{ $l['retard'] > 0 ? \App\Services\FinanceService::dt($l['retard']) : '—' }}</td>
                            <td class="small">{{ implode(' · ', $l['actions']) ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Aucun élève à risque détecté.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    new Chart(chNiveaux, {
        type: 'doughnut',
        data: { labels: ['Critique', 'Élevé', 'Modéré'],
                datasets: [{ data: [{{ $k['critique'] }}, {{ $k['eleve'] }}, {{ $k['modere'] }}], backgroundColor: [BI.rouge, BI.orange, BI.bleu] }] },
        options: { plugins: { legend: { position: 'bottom' } } },
    });

    const top = {!! json_encode($d['liste']->take(15)->map(fn ($l) => ['nom' => $l['eleve']->prenom . ' ' . mb_substr($l['eleve']->nom, 0, 1) . '.', 'pts' => $l['pts']])->values()) !!};
    new Chart(chFacteurs, {
        type: 'bar',
        data: { labels: top.map(t => t.nom),
                datasets: [
                    { label: 'Résultats', data: top.map(t => t.pts.resultats), backgroundColor: BI.rouge },
                    { label: 'Baisse', data: top.map(t => t.pts.baisse), backgroundColor: BI.orange },
                    { label: 'Absences', data: top.map(t => t.pts.absences), backgroundColor: BI.violet },
                    { label: 'Impayés', data: top.map(t => t.pts.impayes), backgroundColor: BI.gris },
                ] },
        options: { scales: { x: { stacked: true }, y: { stacked: true, max: 100 } } },
    });
</script>
@endpush
