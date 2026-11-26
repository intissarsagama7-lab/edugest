@extends('layouts.app')

@section('title', 'BI — Financier ' . $annee)

@section('content')
@include('bi._nav')
@php $dt = fn ($v) => \App\Services\FinanceService::dt($v); $k = $d['kpi']; @endphp

<div class="row g-3 mb-3">
    @foreach ([
        ['Total attendu', $dt($k['attendu']), 'receipt', 'secondary'],
        ['Encaissé', $dt($k['encaisse']), 'cash-coin', 'success'],
        ['Reste à encaisser', $dt($k['reste']), 'hourglass-split', 'warning'],
        ['Taux de recouvrement', $k['taux'] . ' %', 'percent', 'primary'],
        ['Montant en retard', $dt($k['retard']), 'exclamation-octagon', 'danger'],
        ['Familles en retard', $k['nbRetards'], 'people', 'danger'],
    ] as [$label, $valeur, $icone, $couleur])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card kpi shadow-sm h-100"><div class="card-body">
                <div class="text-muted small"><i class="bi bi-{{ $icone }} text-{{ $couleur }}"></i> {{ $label }}</div>
                <div class="fs-5 fw-semibold">{{ $valeur }}</div>
            </div></div>
        </div>
    @endforeach
</div>

@if ($d['courante'] && $d['croissance'] !== null)
    <div class="alert alert-info">
        <i class="bi bi-graph-up-arrow"></i>
        <strong>Prévision :</strong> recettes totales attendues sur l'année ≈ <strong>{{ $dt($d['totalPrevu']) }}</strong>.
        Les encaissements des mois écoulés représentent <strong>{{ round($d['croissance'] * 100) }} %</strong> de la moyenne des années précédentes
        (coefficient appliqué aux mois à venir). Taux de recouvrement sur les échéances déjà passées : <strong>{{ $k['tauxExigible'] }} %</strong>.
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card kpi shadow-sm"><div class="card-body">
            <h2 class="h6">Recettes et dépenses mensuelles {{ $d['courante'] ? '+ prévision' : '' }}</h2>
            <div style="height: 320px"><canvas id="chMois"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Encaissements par mode de paiement</h2>
            <div style="height: 320px"><canvas id="chModes"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Taux de recouvrement par niveau</h2>
            <div style="height: 300px"><canvas id="chNiveaux"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Parents à relancer (15 plus gros retards)</h2>
            <div class="table-responsive" style="max-height: 300px">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Élève</th><th>Classe</th><th>Parent</th><th>Téléphone</th><th class="text-end">Retard</th></tr></thead>
                    <tbody>
                        @forelse ($d['retards'] as $r)
                            <tr>
                                <td>{{ $r['eleve']->prenom }} {{ $r['eleve']->nom }}</td>
                                <td>{{ $r['eleve']->classe?->niveau }} {{ $r['eleve']->classe?->section }}</td>
                                <td>{{ $r['eleve']->parents->first()?->name ?? '—' }}</td>
                                <td>{{ $r['eleve']->parents->first()?->telephone ?? '—' }}</td>
                                <td class="text-end text-danger fw-semibold">{{ $dt($r['retard']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Aucun retard 🎉</td></tr>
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
    new Chart(chMois, {
        type: 'bar',
        data: {
            labels: @json($d['mois']),
            datasets: [
                { label: 'Recettes encaissées', data: @json($d['recettes']), backgroundColor: BI.vert },
                { label: 'Prévision', data: @json($d['prevision']), type: 'line', borderColor: BI.vert, borderDash: [6, 4], backgroundColor: 'transparent', spanGaps: true },
                { label: 'Dépenses', data: @json($d['depenses']), type: 'line', borderColor: BI.rouge, backgroundColor: 'transparent', tension: .3 },
            ],
        },
        options: { scales: { y: { beginAtZero: true, ticks: { callback: v => BI.dt(v) } } },
                   plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ' : ' + BI.dt(c.parsed.y) } } } },
    });

    const modes = @json($d['modes']);
    const libModes = { especes: 'Espèces', virement: 'Virement', cheque: 'Chèque', mobile: 'Paiement mobile' };
    new Chart(chModes, {
        type: 'doughnut',
        data: { labels: Object.keys(modes).map(m => libModes[m] ?? m),
                datasets: [{ data: Object.values(modes), backgroundColor: [BI.bleu, BI.turquoise, BI.orange, BI.violet] }] },
        options: { plugins: { legend: { position: 'bottom' } } },
    });

    const niv = @json($d['parNiveau']);
    new Chart(chNiveaux, {
        type: 'bar',
        data: { labels: Object.keys(niv),
                datasets: [{ label: 'Recouvrement (%)', data: Object.values(niv).map(n => n.attendu ? Math.round(n.paye / n.attendu * 100) : 0),
                             backgroundColor: BI.bleu }] },
        options: { indexAxis: 'y', scales: { x: { beginAtZero: true, max: 100 } }, plugins: { legend: { display: false } } },
    });
</script>
@endpush
