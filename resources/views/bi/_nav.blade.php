{{-- Navigation entre les tableaux de bord BI + choix de l'année --}}
@php
    $onglets = [
        'bi.general'     => ['speedometer2', 'Général'],
        'bi.financier'   => ['cash-stack', 'Financier'],
        'bi.pedagogique' => ['mortarboard', 'Pédagogique'],
        'bi.absences'    => ['calendar-x', 'Absences'],
        'bi.risques'     => ['exclamation-triangle', 'Early Warning'],
        'bi.strategique' => ['lightbulb', 'Stratégique'],
    ];
@endphp
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <ul class="nav nav-pills flex-nowrap overflow-auto pb-1">
        @foreach ($onglets as $route => [$icone, $label])
            @if (Route::has($route))
                <li class="nav-item">
                    <a class="nav-link text-nowrap {{ request()->routeIs($route) ? 'active' : '' }}"
                       href="{{ route($route, request()->only('annee')) }}">
                        <i class="bi bi-{{ $icone }}"></i> {{ $label }}
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
    @isset($annees)
        <form method="GET">
            <select name="annee" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($annees as $a)
                    <option value="{{ $a }}" @selected($a === $annee)>{{ $a }}</option>
                @endforeach
            </select>
        </form>
    @endisset
</div>

@once
@prepend('scripts')
<script>
    // Palette commune à tous les graphiques
    const BI = {
        bleu: '#2f6fed', vert: '#1e8449', rouge: '#c0392b', orange: '#e67e22',
        gris: '#95a5a6', violet: '#8e44ad', turquoise: '#16a085', jaune: '#f1c40f',
        alpha: (hex, a) => hex + Math.round(a * 255).toString(16).padStart(2, '0'),
        dt: v => new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(v) + ' DT',
    };
    Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
    Chart.defaults.plugins.legend.labels.boxWidth = 12;
    Chart.defaults.maintainAspectRatio = false;
</script>
@endprepend
@endonce
