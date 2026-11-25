<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Reçu n° {{ $paiement->id }}</title>
    <style>
        @page { margin: 25px 30px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #1e2a3a; }
        .entete { width: 100%; border-bottom: 2px solid #1e2a3a; margin-bottom: 14px; }
        .entete td { vertical-align: top; padding-bottom: 8px; }
        h1 { font-size: 18px; margin: 0; }
        table.detail { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.detail td { border: 1px solid #d5dbe3; padding: 7px; }
        table.detail td.lbl { background: #f3f5f9; width: 35%; font-weight: bold; }
        .montant { font-size: 20px; font-weight: bold; color: #1e8449; }
        .solde { width: 100%; border-collapse: collapse; }
        .solde td { border: 1px solid #d5dbe3; padding: 7px; text-align: center; }
        .pied { margin-top: 18px; font-size: 10px; color: #7a8596; }
    </style>
</head>
<body>
@php $dt = fn ($v) => \App\Services\FinanceService::dt($v); $e = $paiement->eleve; @endphp

<table class="entete">
    <tr>
        <td><h1>{{ $e->ecole->nom }}</h1>{{ $e->ecole->ville }}</td>
        <td style="text-align:right"><h1>REÇU DE PAIEMENT</h1>N° {{ str_pad($paiement->id, 6, '0', STR_PAD_LEFT) }}</td>
    </tr>
</table>

<table class="detail">
    <tr><td class="lbl">Élève</td><td>{{ $e->nom }} {{ $e->prenom }} ({{ $e->matricule ?? '—' }})</td></tr>
    <tr><td class="lbl">Classe</td><td>{{ $e->classe ? $e->classe->niveau . ' ' . $e->classe->section : '—' }} — Année {{ $paiement->annee_scolaire }}</td></tr>
    <tr><td class="lbl">Objet</td><td>{{ $paiement->frais?->libelle ?? 'Paiement libre' }}</td></tr>
    <tr><td class="lbl">Date du paiement</td><td>{{ $paiement->date_paiement->format('d/m/Y') }}</td></tr>
    <tr><td class="lbl">Mode</td><td>{{ $modes[$paiement->mode] ?? $paiement->mode }}{{ $paiement->reference ? ' — Réf. ' . $paiement->reference : '' }}</td></tr>
    <tr><td class="lbl">Montant reçu</td><td class="montant">{{ $dt($paiement->montant) }}</td></tr>
</table>

<table class="solde">
    <tr>
        <td>Total dû<br><strong>{{ $dt($situation['du']) }}</strong></td>
        <td>Total payé<br><strong>{{ $dt($situation['paye']) }}</strong></td>
        <td>Reste à payer<br><strong>{{ $dt($situation['reste']) }}</strong></td>
    </tr>
</table>

<div class="pied">
    Enregistré par {{ $paiement->enregistrePar?->name ?? '—' }} — Édité le {{ now()->format('d/m/Y à H:i') }}.
    Ce reçu est généré automatiquement et fait foi de paiement.
</div>
</body>
</html>