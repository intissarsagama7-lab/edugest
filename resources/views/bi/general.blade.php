@extends('layouts.app')

@section('title', 'BI — Vue globale ' . $annee)

@section('content')
@include('bi._nav')

{{-- KPI --}}
<div class="row g-3 mb-3">
    @foreach ([
        ['Élèves actifs', $d['kpi']['eleves'], 'people', 'primary'],
        ['Enseignants', $d['kpi']['enseignants'], 'person-badge', 'success'],
        ['Classes', $d['kpi']['classes'], 'grid-3x3-gap', 'secondary'],
        ['Taux d\'occupation', $d['kpi']['occupation'] . ' %', 'pie-chart', $d['kpi']['occupation'] > 100 ? 'danger' : 'info'],
        ['Élèves / enseignant', $d['kpi']['ratio'], 'diagram-3', 'warning'],
        ['Capacité d\'accueil', $d['kpi']['capacite'], 'building', 'dark'],
    ] as [$label, $valeur, $icone, $couleur])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card kpi shadow-sm h-100"><div class="card-body">
                <div class="text-muted small"><i class="bi bi-{{ $icone }} text-{{ $couleur }}"></i> {{ $label }}</div>
                <div class="fs-4 fw-semibold">{{ $valeur }}</div>
            </div></div>
        </div>
    @endforeach
</div>

{{-- Alertes --}}
@if ($d['alertes']->isNotEmpty())
    <div class="alert alert-warning">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Alertes d'effectifs</div>
        @foreach ($d['alertes'] as $a)
            <span class="badge {{ $a['type'] === 'surchargee' ? 'text-bg-danger' : 'text-bg-secondary' }} me-1 mb-1">
                {{ $a['classe'] }} : {{ $a['effectif'] }}/{{ $a['capacite'] }} ({{ $a['taux'] }} %) —
                {{ $a['type'] === 'surchargee' ? 'surchargée' : 'sous-remplie' }}
            </span>
        @endforeach
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card kpi shadow-sm"><div class="card-body">
            <h2 class="h6">Effectif actuel vs capacité d'accueil par classe</h2>
            <div style="height: 300px"><canvas id="chClasses"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Répartition par niveau</h2>
            <div style="height: 300px"><canvas id="chNiveaux"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card kpi shadow-sm"><div class="card-body">
            <h2 class="h6">Évolution des inscriptions par année scolaire</h2>
            <div style="height: 300px"><canvas id="chEvolution"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Répartition filles / garçons</h2>
            <div style="height: 300px"><canvas id="chSexe"></canvas></div>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const classes = @json($d['classes']);
    new Chart(chClasses, {
        type: 'bar',
        data: {
            labels: classes.map(c => c.label),
            datasets: [
                { label: 'Effectif', data: classes.map(c => c.effectif),
                  backgroundColor: classes.map(c => c.effectif > c.capacite ? BI.rouge : BI.bleu) },
                { label: 'Capacité', data: classes.map(c => c.capacite), type: 'line',
                  borderColor: BI.gris, borderDash: [5, 5], pointRadius: 0, fill: false },
            ],
        },
        options: { scales: { y: { beginAtZero: true } } },
    });

    const niveaux = @json($d['parNiveau']);
    new Chart(chNiveaux, {
        type: 'doughnut',
        data: {
            labels: Object.keys(niveaux),
            datasets: [{ data: Object.values(niveaux),
                backgroundColor: [BI.bleu, BI.turquoise, BI.vert, BI.jaune, BI.orange, BI.violet] }],
        },
        options: { plugins: { legend: { position: 'bottom' } } },
    });

    const evo = @json($d['evolution']);
    new Chart(chEvolution, {
        type: 'bar',
        data: {
            labels: Object.keys(evo),
            datasets: [
                { label: 'Nouvelles inscriptions', data: Object.values(evo).map(e => e.nouvelles), backgroundColor: BI.vert, stack: 'insc' },
                { label: 'Réinscriptions', data: Object.values(evo).map(e => e.reinscriptions), backgroundColor: BI.bleu, stack: 'insc' },
                { label: 'Départs (abandons + transferts)', data: Object.values(evo).map(e => e.departs), backgroundColor: BI.rouge, stack: 'dep' },
            ],
        },
        options: { scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } } },
    });

    const sexe = @json($d['sexe']);
    new Chart(chSexe, {
        type: 'pie',
        data: { labels: Object.keys(sexe), datasets: [{ data: Object.values(sexe), backgroundColor: [BI.bleu, '#e84393'] }] },
        options: { plugins: { legend: { position: 'bottom' } } },
    });
</script>
@endpush
