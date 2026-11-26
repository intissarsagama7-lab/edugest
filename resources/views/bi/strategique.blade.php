@extends('layouts.app')

@section('title', 'BI — Stratégique et prévisions')

@section('content')
@include('bi._nav')
@php $p = $d['prevision']; $b = $d['base']; $dt = fn ($v) => \App\Services\FinanceService::dt($v); @endphp

{{-- Prévision N+1 --}}
<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6"><i class="bi bi-graph-up-arrow text-primary"></i> Prévision des inscriptions {{ $d['suivante'] }}</h2>
            <div class="display-6 fw-semibold">{{ $p['retenue'] }} <span class="fs-6 text-muted">élèves</span></div>
            <table class="table table-sm small mt-2 mb-0">
                <tr><td>Méthode 1 — Régression linéaire <span class="text-muted">(tendance {{ $p['pente'] >= 0 ? '+' : '' }}{{ $p['pente'] }} élèves/an)</span></td><td class="text-end fw-semibold">{{ $p['regression'] }}</td></tr>
                <tr><td>Méthode 2 — Flux de cohortes <span class="text-muted">(passages + nouvelle 1ère − départs)</span></td><td class="text-end fw-semibold">{{ $p['cohortes'] }}</td></tr>
                <tr class="table-light"><td>Prévision retenue (moyenne des deux)</td><td class="text-end fw-semibold">{{ $p['retenue'] }}</td></tr>
            </table>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6"><i class="bi bi-lightbulb text-warning"></i> Recommandations automatiques</h2>
            <ul class="list-unstyled mb-0" style="max-height: 230px; overflow: auto">
                @forelse ($d['recommandations'] as [$c, $icone, $texte])
                    <li class="d-flex gap-2 mb-2 small"><i class="bi bi-{{ $icone }} text-{{ $c }} fs-5"></i><span>{{ $texte }}</span></li>
                @empty
                    <li class="text-muted">Aucune action prioritaire détectée.</li>
                @endforelse
            </ul>
        </div></div>
    </div>
</div>

{{-- Comparaison des années --}}
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Effectifs + prévision</h2>
            <div style="height: 260px"><canvas id="chEffectifs"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Résultats par année</h2>
            <div style="height: 260px"><canvas id="chResultats"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card kpi shadow-sm h-100"><div class="card-body">
            <h2 class="h6">Recettes vs dépenses (année en cours estimée)</h2>
            <div style="height: 260px"><canvas id="chFinances"></canvas></div>
        </div></div>
    </div>
</div>

{{-- Simulateur de scénarios --}}
<div class="card kpi shadow-sm">
    <div class="card-body">
        <h2 class="h6"><i class="bi bi-sliders text-primary"></i> Simulateur de scénarios {{ $d['suivante'] }}</h2>
        <div class="row g-4">
            <div class="col-lg-4">
                <label class="form-label small">Variation des effectifs vs prévision : <strong id="vEff">0</strong> %</label>
                <input type="range" class="form-range" id="sEff" min="-30" max="30" value="0">
                <label class="form-label small">Hausse des frais de scolarité : <strong id="vFrais">5</strong> %</label>
                <input type="range" class="form-range" id="sFrais" min="0" max="20" value="5">
                <label class="form-label small">Taux de recouvrement : <strong id="vRec">{{ round($b['recouvrement']) }}</strong> %</label>
                <input type="range" class="form-range" id="sRec" min="70" max="100" value="{{ round($b['recouvrement']) }}">
                <label class="form-label small">Élèves par enseignant visé : <strong id="vRatio">{{ $b['ratio'] }}</strong></label>
                <input type="range" class="form-range" id="sRatio" min="12" max="30" value="{{ $b['ratio'] }}">
            </div>
            <div class="col-lg-8">
                <div class="row g-3 text-center" id="resultats">
                    @foreach (['rEff' => 'Élèves', 'rRecettes' => 'Recettes prévues', 'rDepenses' => 'Dépenses prévues', 'rSolde' => 'Solde',
                               'rEns' => 'Enseignants nécessaires', 'rClasses' => 'Classes nécessaires'] as $id => $label)
                        <div class="col-6 col-md-4">
                            <div class="border rounded p-2 h-100">
                                <div class="small text-muted">{{ $label }}</div>
                                <div class="fs-5 fw-semibold" id="{{ $id }}">—</div>
                                <div class="small" id="{{ $id }}Info"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const H = @json($d['historique']);
    const annees = Object.keys(H);
    const P = @json($p);
    const B = @json($b);
    const suivante = @json($d['suivante']);

    new Chart(chEffectifs, {
        type: 'bar',
        data: { labels: [...annees, suivante + ' (prév.)'],
                datasets: [{ label: 'Élèves inscrits', data: [...annees.map(a => H[a].effectif), P.retenue],
                             backgroundColor: [...annees.map(() => BI.bleu), BI.alpha(BI.bleu, .35)], borderColor: BI.bleu, borderWidth: 1 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } },
    });

    new Chart(chResultats, {
        type: 'bar',
        data: { labels: annees.map(a => H[a].estime ? a + ' (en cours)' : a),
                datasets: [
                    { label: 'Moyenne /20', data: annees.map(a => H[a].moyenne), backgroundColor: BI.turquoise, yAxisID: 'y' },
                    { label: 'Réussite (%)', data: annees.map(a => H[a].reussite), type: 'line', borderColor: BI.vert, backgroundColor: BI.vert, yAxisID: 'y2' },
                ] },
        options: { scales: { y: { min: 0, max: 20 }, y2: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false } } } },
    });

    new Chart(chFinances, {
        type: 'bar',
        data: { labels: annees.map(a => H[a].estime ? a + ' (est.)' : a),
                datasets: [{ label: 'Recettes', data: annees.map(a => H[a].recettes), backgroundColor: BI.vert },
                           { label: 'Dépenses', data: annees.map(a => H[a].depenses), backgroundColor: BI.rouge }] },
        options: { scales: { y: { beginAtZero: true, ticks: { callback: v => BI.dt(v) } } } },
    });

    // ----- Simulateur (calculs côté navigateur) -----
    const $ = id => document.getElementById(id);
    function simuler() {
        const eff = Math.round(B.effectif * (1 + $('sEff').value / 100));
        const frais = B.fraisMoyen / 1.05 * (1 + $('sFrais').value / 100);
        const recettes = eff * frais * $('sRec').value / 100;
        const depenses = B.depenses * (eff / B.effectif);  // dépenses proportionnelles à l'effectif (approximation)
        const ens = Math.ceil(eff / $('sRatio').value);
        const classes = Math.ceil(eff / B.capacite);

        $('vEff').textContent = $('sEff').value; $('vFrais').textContent = $('sFrais').value;
        $('vRec').textContent = $('sRec').value; $('vRatio').textContent = $('sRatio').value;

        $('rEff').textContent = eff;
        $('rRecettes').textContent = BI.dt(recettes);
        $('rDepenses').textContent = BI.dt(depenses);
        $('rSolde').textContent = BI.dt(recettes - depenses);
        $('rSolde').className = 'fs-5 fw-semibold ' + (recettes >= depenses ? 'text-success' : 'text-danger');
        $('rEns').textContent = ens;
        $('rEnsInfo').innerHTML = ens > B.enseignants ? `<span class="text-danger">+${ens - B.enseignants} à recruter</span>` : `<span class="text-success">${B.enseignants} actuels : suffisant</span>`;
        $('rClasses').textContent = classes;
        $('rClassesInfo').innerHTML = classes > B.salles ? `<span class="text-danger">${classes - B.salles} salle(s) manquante(s)</span>` : `<span class="text-success">${B.salles} salles disponibles</span>`;
    }
    ['sEff', 'sFrais', 'sRec', 'sRatio'].forEach(id => $(id).addEventListener('input', simuler));
    simuler();
</script>
@endpush
