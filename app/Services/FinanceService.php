<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\Frais;
use App\Models\Paiement;

class FinanceService
{
    /**
     * Situation financière d'un élève pour une année scolaire.
     * Retourne : du, paye, reste, exigible (échéances passées), retard.
     */
    public function situation(Eleve $eleve, ?string $annee = null): array
    {
        $annee ??= $eleve->ecole->annee_scolaire_courante;
        $niveau = $eleve->classe?->niveau;

        $frais = $niveau
            ? Frais::where('annee_scolaire', $annee)->where('niveau', $niveau)->get()
            : collect();

        $du       = (float) $frais->sum('montant');
        $exigible = (float) $frais->filter(fn ($f) => $f->echeance === null || $f->echeance->isPast())->sum('montant');
        $paye     = (float) Paiement::where('eleve_id', $eleve->id)->where('annee_scolaire', $annee)->sum('montant');

        return [
            'du'       => $du,
            'paye'     => $paye,
            'reste'    => max(0, round($du - $paye, 3)),
            'exigible' => $exigible,
            'retard'   => max(0, round($exigible - $paye, 3)),
        ];
    }

    /** Formatage en dinars tunisiens : 1 234,500 DT */
    public static function dt(?float $montant): string
    {
        return number_format((float) $montant, 3, ',', ' ') . ' DT';
    }
}