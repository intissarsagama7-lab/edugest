@extends('layouts.app')

@section('title', 'BI — Absences ' . $annee)

@section('content')
@include('bi._nav')
@php $k = $d['kpi']; $r = $d['correlation']; @endphp

<div class="row g-3 mb-3">
    @foreach ([
        ['Absences', $k['absences'], 'calendar-x', 'danger'],
        ['Retards', $k['retards'], 'clock-history', 'warning'],
        ['Justifiées', $k['justifiees'] . ' %', 'check2-square', 'success'],
        ['Taux d\'absentéisme', $k['taux'] . ' %', 'percent', 'primary'],
        ['Absences / élève', $k['parEleve'], 'person', 'secondary'],
        ['Jours de classe', $k['jours'], 'calendar3', 'dark'],
    ] as [$label, $valeur, $icone, $couleur])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card kpi shadow-sm h-100"><div class="card-body">
                <div class="text-muted small"><i class="bi bi-{{ $icone }} text-{{ $couleur }}"></i> {{ $label }}</div>
                <div class="fs-5 fw-semibold">{{ $valeur }}</div>
            </div></div>
        </div>
    @endforeach
</div>

@if ($r !== null)
    <div class="alert {{ $r <= -0.3 ? 'alert-danger' : 'alert-info' }}">
        <i class="bi bi-diagram-2"></i>
        <strong>Corrélation absences ↔ résultats : r = {{ number_format($r, 2, ',', '') }}</strong>.
        @if ($r <= -0.5) Lien négatif <strong>fort</strong> : plus un élève s'absente, plus sa moyenne baisse. Le suivi de l'assiduité est un levier prioritaire.
        @elseif ($r <= -0.3) Lien négatif <strong>modéré</strong> entre absentéisme et moyenne.
        @else Pas de lien marqué entre absences et résultats sur cette période.
        @endif
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card kpi shadow-sm"><div class="card-body">
            <h2 class="h6">Évolution mensuelle des absences et retards</h2>
            <div style="height: 300px"><canvas id="chMois"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Absences justifiées / non justifiées</h2>
            <div style="height: 300px"><canvas id="chJustif"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card kpi shadow-sm"><div class="card-body">
            <h2 class="h6">Relation entre absentéisme et moyenne annuelle (1 point = 1 élève)</h2>
            <div style="height: 320px"><canvas id="chCorr"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Absences pour 10 élèves, par classe</h2>
            <div style="height: 320px"><canvas id="chClasses"></canvas></div>
        </div></div>
    </div>
    <div class="col-12">
        <div class="card kpi shadow-sm"><div class="card-body">
            <h2 class="h6">Absences répétées non justifiées (≥ 5) <span class="badge text-bg-danger">{{ $d['repetees']->count() }}</span></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Élève</th><th>Classe</th><th class="text-end">Absences non justifiées</th><th class="text-end">Moyenne annuelle</th></tr></thead>
                    <tbody>
                        @forelse ($d['repetees'] as $l)
                            <tr>
                                <td>{{ $l['eleve']->prenom }} {{ $l['eleve']->nom }}</td>
                                <td>{{ $l['eleve']->classe?->niveau }} {{ $l['eleve']->classe?->section }}</td>
                                <td class="text-end text-danger fw-semibold">{{ $l['nb'] }}</td>
                                <td class="text-end {{ ($l['moyenne'] ?? 20) < 10 ? 'text-danger' : '' }}">{{ $l['moyenne'] !== null ? number_format($l['moyenne'], 2, ',', '') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Aucun élève avec des absences répétées.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const m = @json($d['mensuel']);
    new Chart(chMois, {
        type: 'bar',
        data: { labels: @json($d['mois']),
                datasets: [{ label: 'Absences', data: m.absences, backgroundColor: BI.rouge },
                           { label: 'Retards', data: m.retards, backgroundColor: BI.orange }] },
        options: { scales: { y: { beginAtZero: true } } },
    });

    const j = @json($d['justif']);
    new Chart(chJustif, {
        type: 'doughnut',
        data: { labels: Object.keys(j), datasets: [{ data: Object.values(j), backgroundColor: [BI.vert, BI.rouge] }] },
        options: { plugins: { legend: { position: 'bottom' } } },
    });

    new Chart(chCorr, {
        type: 'scatter',
        data: { datasets: [{ label: 'Élèves', data: @json($d['points']), backgroundColor: BI.alpha(BI.bleu, .45), pointRadius: 4 }] },
        options: { plugins: { legend: { display: false } },
                   scales: { x: { title: { display: true, text: "Nombre d'absences" }, beginAtZero: true },
                             y: { title: { display: true, text: 'Moyenne annuelle /20' }, min: 0, max: 20 } } },
    });

    const cl = @json($d['parClasse']);
    new Chart(chClasses, {
        type: 'bar',
        data: { labels: cl.map(c => c.label), datasets: [{ label: 'Absences pour 10 élèves', data: cl.map(c => c.pour10), backgroundColor: BI.violet }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } },
    });
</script>
@endpush
