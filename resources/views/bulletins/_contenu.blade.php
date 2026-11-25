<style>
    .bul { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; color: #1e2a3a; }
    .bul h1 { font-size: 18px; margin: 0; }
    .bul .entete { width: 100%; border-bottom: 2px solid #1e2a3a; padding-bottom: 8px; margin-bottom: 12px; }
    .bul .entete td { vertical-align: top; }
    .bul .infos { width: 100%; margin-bottom: 12px; background: #f3f5f9; }
    .bul .infos td { padding: 6px 8px; }
    .bul table.notes { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    .bul table.notes th { background: #1e2a3a; color: #fff; padding: 6px; font-size: 11px; }
    .bul table.notes td { border: 1px solid #d5dbe3; padding: 6px; text-align: center; }
    .bul table.notes td.matiere { text-align: left; font-weight: bold; }
    .bul .faible { color: #c0392b; font-weight: bold; }
    .bul .bon { color: #1e8449; font-weight: bold; }
    .bul .synthese { width: 100%; border-collapse: collapse; }
    .bul .synthese td { border: 1px solid #d5dbe3; padding: 8px; }
    .bul .big { font-size: 20px; font-weight: bold; }
    .bul .signatures { width: 100%; margin-top: 30px; }
    .bul .signatures td { width: 50%; text-align: center; height: 60px; vertical-align: top; }
</style>

@php
    $fmt = fn ($v) => $v === null ? '—' : number_format($v, 2, ',', ' ');
    $classeNote = fn ($v) => $v === null ? '' : ($v < 10 ? 'faible' : ($v >= 14 ? 'bon' : ''));
@endphp

<div class="bul">
    <table class="entete">
        <tr>
            <td>
                <h1>{{ $ecole->nom }}</h1>
                <div>{{ $ecole->ville }}</div>
            </td>
            <td style="text-align: right">
                <h1>Bulletin scolaire</h1>
                <div>Trimestre {{ $trimestre }} — Année {{ $classe->annee_scolaire }}</div>
            </td>
        </tr>
    </table>

    <table class="infos">
        <tr>
            <td><strong>Élève :</strong> {{ $eleve->nom }} {{ $eleve->prenom }}</td>
            <td><strong>Matricule :</strong> {{ $eleve->matricule ?? '—' }}</td>
            <td><strong>Né(e) le :</strong> {{ $eleve->date_naissance?->format('d/m/Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td><strong>Classe :</strong> {{ $classe->niveau }} {{ $classe->section }}</td>
            <td><strong>Effectif :</strong> {{ $effectif }} élèves</td>
            <td><strong>Titulaire :</strong> {{ $classe->titulaire?->user?->name ?? '—' }}</td>
        </tr>
    </table>

    <table class="notes">
        <thead>
            <tr>
                <th style="text-align:left">Matière</th>
                <th>Coef.</th>
                <th>Moyenne élève /20</th>
                <th>Moy. classe</th>
                <th>Min</th>
                <th>Max</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($matieres as $m)
                @php $moy = $mesNotes['matieres'][$m->id] ?? null; $s = $stats[$m->id] ?? null; @endphp
                <tr>
                    <td class="matiere">{{ $m->nom }}</td>
                    <td>{{ rtrim(rtrim($m->coefficient, '0'), '.') }}</td>
                    <td class="{{ $classeNote($moy) }}">{{ $fmt($moy) }}</td>
                    <td>{{ $fmt($s['moyenne'] ?? null) }}</td>
                    <td>{{ $fmt($s['min'] ?? null) }}</td>
                    <td>{{ $fmt($s['max'] ?? null) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="synthese">
        <tr>
            <td style="width: 34%">
                Moyenne générale<br>
                <span class="big {{ $classeNote($mesNotes['generale']) }}">{{ $fmt($mesNotes['generale']) }} / 20</span>
            </td>
            <td style="width: 33%">
                Rang<br>
                <span class="big">{{ $mesNotes['rang'] ?? '—' }}</span> / {{ $effectif }}
            </td>
            <td style="width: 33%">
                Appréciation<br>
                <span class="big">{{ $appreciation }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                Moyenne de la classe : <strong>{{ $fmt($moyClasse) }}</strong>
                &nbsp;|&nbsp; Plus forte : <strong>{{ $fmt($moyMax) }}</strong>
                &nbsp;|&nbsp; Plus faible : <strong>{{ $fmt($moyMin) }}</strong>
                @if ($trimestre === 3 && $mesNotes['generale'] !== null)
                    &nbsp;|&nbsp; Décision : <strong>{{ $mesNotes['generale'] >= 10 ? 'Admis(e)' : 'Redouble' }}</strong>
                @endif
            </td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td>L'enseignant(e) titulaire</td>
            <td>Le directeur / La directrice</td>
        </tr>
    </table>

    <div style="font-size: 10px; color: #7a8596; text-align: right">Édité le {{ now()->format('d/m/Y à H:i') }}</div>
</div>