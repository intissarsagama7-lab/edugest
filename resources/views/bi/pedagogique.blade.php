@extends('layouts.app')

@section('title', 'BI — Pédagogique ' . $annee)

@section('content')
@include('bi._nav')
@php $f = fn ($v) => $v === null ? '—' : number_format($v, 2, ',', ' '); $k = $d['kpi']; @endphp

<div class="d-flex gap-2 mb-3 align-items-center">
    <span class="text-muted small">Trimestre :</span>
    @foreach ($d['trimestres'] as $t)
        <a href="{{ route('bi.pedagogique', ['annee' => $annee, 'trimestre' => $t]) }}"
           class="btn btn-sm {{ $t === $d['trimestre'] ? 'btn-primary' : 'btn-outline-primary' }}">T{{ $t }}</a>
    @endforeach
</div>

<div class="row g-3 mb-3">
    @foreach ([
        ['Moyenne générale', $f($k['moyenne']) . ' / 20', 'graph-up', 'primary'],
        ['Taux de réussite (≥ 10)', $k['reussite'] . ' %', 'check2-circle', 'success'],
        ['Taux d\'échec', round(100 - $k['reussite'], 1) . ' %', 'x-circle', 'danger'],
        ['Élèves en difficulté (< 10)', $k['difficulte'], 'emoji-frown', 'danger'],
        ['À accompagner', $k['accompagner'], 'person-raised-hand', 'warning'],
        ['Élèves évalués', $k['evalues'], 'people', 'secondary'],
    ] as [$label, $valeur, $icone, $couleur])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card kpi shadow-sm h-100"><div class="card-body">
                <div class="text-muted small"><i class="bi bi-{{ $icone }} text-{{ $couleur }}"></i> {{ $label }}</div>
                <div class="fs-5 fw-semibold">{{ $valeur }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Moyenne et taux de réussite par classe (T{{ $d['trimestre'] }})</h2>
            <div style="height: 320px"><canvas id="chClasses"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Classement des matières</h2>
            <div style="height: 320px"><canvas id="chMatieres"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Évolution des moyennes entre trimestres (par niveau)</h2>
            <div style="height: 320px"><canvas id="chEvolution"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Élèves nécessitant un accompagnement pédagogique <span class="badge text-bg-warning">{{ $d['suivi']->count() }}</span></h2>
            <p class="small text-muted mb-2">Moyenne &lt; 10 ou baisse d'au moins 2 points par rapport au trimestre précédent.</p>
            <div class="table-responsive" style="max-height: 290px">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Élève</th><th>Classe</th><th class="text-end">Moyenne</th><th class="text-end">Rang</th><th class="text-end">Évolution</th></tr></thead>
                    <tbody>
                        @forelse ($d['suivi'] as $s)
                            <tr>
                                <td>{{ $s['eleve']->prenom }} {{ $s['eleve']->nom }}</td>
                                <td>{{ $s['classe']?->niveau }} {{ $s['classe']?->section }}</td>
                                <td class="text-end fw-semibold {{ $s['moyenne'] < 10 ? 'text-danger' : '' }}">{{ $f($s['moyenne']) }}</td>
                                <td class="text-end">{{ $s['rang'] }}</td>
                                <td class="text-end">
                                    @if ($s['baisse'] === null) <span class="text-muted">—</span>
                                    @elseif ($s['baisse'] > 0) <span class="text-danger"><i class="bi bi-arrow-down"></i> {{ $f($s['baisse']) }}</span>
                                    @else <span class="text-success"><i class="bi bi-arrow-up"></i> {{ $f(-$s['baisse']) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Aucun élève à signaler.</td></tr>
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
    const cl = @json($d['parClasse']);
    new Chart(chClasses, {
        type: 'bar',
        data: {
            labels: cl.map(c => c.label),
            datasets: [
                { label: 'Moyenne /20', data: cl.map(c => c.moyenne), backgroundColor: cl.map(c => c.moyenne < 10 ? BI.rouge : BI.bleu), yAxisID: 'y' },
                { label: 'Taux de réussite (%)', data: cl.map(c => c.reussite), type: 'line', borderColor: BI.vert, backgroundColor: BI.vert, yAxisID: 'y2' },
            ],
        },
        options: { scales: { y: { min: 0, max: 20, title: { display: true, text: '/20' } },
                             y2: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false }, title: { display: true, text: '%' } } } },
    });

    const mat = @json($d['matieres']);
    new Chart(chMatieres, {
        type: 'bar',
        data: { labels: mat.map(m => m.nom),
                datasets: [{ label: 'Moyenne /20', data: mat.map(m => m.moyenne), backgroundColor: mat.map((m, i) => i === 0 ? BI.vert : (i === mat.length - 1 ? BI.rouge : BI.bleu)) }] },
        options: { indexAxis: 'y', scales: { x: { min: 0, max: 20 } }, plugins: { legend: { display: false } } },
    });

    const evo = @json($d['evolution']);
    const couleurs = [BI.bleu, BI.turquoise, BI.vert, BI.jaune, BI.orange, BI.violet];
    new Chart(chEvolution, {
        type: 'line',
        data: { labels: ['T1', 'T2', 'T3'],
                datasets: Object.entries(evo).map(([niv, v], i) => ({ label: niv, data: Object.values(v), borderColor: couleurs[i % 6], backgroundColor: couleurs[i % 6], tension: .3, spanGaps: true })) },
        options: { scales: { y: { suggestedMin: 8, suggestedMax: 16 } } },
    });
</script>
@endpush
