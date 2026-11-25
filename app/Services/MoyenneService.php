<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Matiere;
use App\Models\Note;

class MoyenneService
{
    /**
     * Moyennes de tous les élèves d'une classe pour un trimestre.
     *
     * Retourne : [
     *   eleve_id => [
     *     'matieres' => [matiere_id => moyenne /20],
     *     'generale' => moyenne générale pondérée /20,
     *     'rang'     => rang dans la classe,
     *   ], ...
     * ]
     */
    public function pourClasse(Classe $classe, int $trimestre): array
    {
        $coefficients = Matiere::where('niveau', $classe->niveau)->pluck('coefficient', 'id');

        $notes = Note::query()
            ->join('evaluations', 'evaluations.id', '=', 'notes.evaluation_id')
            ->where('evaluations.classe_id', $classe->id)
            ->where('evaluations.trimestre', $trimestre)
            ->whereNull('evaluations.deleted_at')
            ->get(['notes.eleve_id', 'notes.valeur', 'evaluations.matiere_id', 'evaluations.bareme']);

        $resultats = [];

        foreach ($notes->groupBy('eleve_id') as $eleveId => $notesEleve) {
            // 1) Moyenne par matière (chaque note ramenée sur 20)
            $moyMatieres = [];
            foreach ($notesEleve->groupBy('matiere_id') as $matiereId => $ns) {
                $moyMatieres[$matiereId] = round($ns->avg(fn ($n) => $n->valeur / $n->bareme * 20), 2);
            }

            // 2) Moyenne générale pondérée par les coefficients
            $somme = 0;
            $totalCoef = 0;
            foreach ($moyMatieres as $matiereId => $moy) {
                $coef = (float) ($coefficients[$matiereId] ?? 1);
                $somme += $moy * $coef;
                $totalCoef += $coef;
            }

            $resultats[$eleveId] = [
                'matieres' => $moyMatieres,
                'generale' => $totalCoef > 0 ? round($somme / $totalCoef, 2) : null,
                'rang'     => null,
            ];
        }

        // 3) Rang (ex æquo = même rang)
        $rang = 0;
        $position = 0;
        $precedente = null;
        foreach (collect($resultats)->sortByDesc('generale') as $eleveId => $r) {
            $position++;
            if ($r['generale'] !== $precedente) {
                $rang = $position;
                $precedente = $r['generale'];
            }
            $resultats[$eleveId]['rang'] = $rang;
        }

        return $resultats;
    }

    /** Statistiques de la classe par matière : moyenne, min, max */
    public function statsClasse(array $resultats): array
    {
        $stats = [];
        foreach ($resultats as $r) {
            foreach ($r['matieres'] as $matiereId => $moy) {
                $stats[$matiereId][] = $moy;
            }
        }

        return collect($stats)->map(fn ($vals) => [
            'moyenne' => round(array_sum($vals) / count($vals), 2),
            'min'     => min($vals),
            'max'     => max($vals),
        ])->all();
    }

    /** Appréciation selon la moyenne générale */
    public static function appreciation(?float $moy): string
    {
        return match (true) {
            $moy === null => '—',
            $moy >= 16    => 'Excellent',
            $moy >= 14    => 'Très bien',
            $moy >= 12    => 'Bien',
            $moy >= 10    => 'Passable',
            default       => 'Insuffisant',
        };
    }
}