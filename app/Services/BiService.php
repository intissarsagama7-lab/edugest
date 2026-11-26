<?php

namespace App\Services;

use App\Models\Absence;
use App\Models\Classe;
use App\Models\Creneau;
use App\Models\Depense;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Frais;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Paiement;
use App\Models\Salle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Module Business Intelligence & Aide à la décision.
 *
 * Toutes les requêtes passent par les modèles Eloquent : le scope multi-école
 * filtre automatiquement sur l'école de l'utilisateur connecté.
 * Les regroupements par date (mois) sont faits en PHP pour fonctionner
 * à l'identique sur SQLite (local) et PostgreSQL (Render).
 */
class BiService
{
    public function __construct(private MoyenneService $moyennes) {}

    /** Cache des moyennes : [annee][trimestre][classe_id] => résultats MoyenneService */
    private array $cacheMoy = [];

    /** Moyennes de toutes les classes d'une année, par trimestre (seulement les trimestres avec des notes) */
    public function moyennesAnnee(string $annee): array
    {
        if (! isset($this->cacheMoy[$annee])) {
            $res = [];
            foreach (Classe::where('annee_scolaire', $annee)->get() as $classe) {
                foreach ([1, 2, 3] as $t) {
                    $r = $this->moyennes->pourClasse($classe, $t);
                    if ($r) {
                        $res[$t][$classe->id] = $r;
                    }
                }
            }
            ksort($res);
            $this->cacheMoy[$annee] = $res;
        }

        return $this->cacheMoy[$annee];
    }

    /** Moyenne annuelle de chaque élève (moyenne de ses moyennes trimestrielles disponibles) */
    public function moyennesAnnuelles(string $annee): array
    {
        $parEleve = [];
        foreach ($this->moyennesAnnee($annee) as $classes) {
            foreach ($classes as $resultats) {
                foreach ($resultats as $eleveId => $r) {
                    if ($r['generale'] !== null) {
                        $parEleve[$eleveId][] = $r['generale'];
                    }
                }
            }
        }

        return array_map(fn ($v) => round(array_sum($v) / count($v), 2), $parEleve);
    }

    /** Nombre de jours de classe (lundi -> samedi) entre deux dates */
    private function joursScolaires(Carbon $debut, Carbon $fin): int
    {
        $n = 0;
        for ($d = $debut->copy(); $d->lte($fin); $d->addDay()) {
            if ($d->dayOfWeekIso !== 7) {
                $n++;
            }
        }

        return max(1, $n);
    }

    /** Coefficient de corrélation de Pearson */
    private function pearson(array $x, array $y): ?float
    {
        $n = count($x);
        if ($n < 3) {
            return null;
        }
        $mx = array_sum($x) / $n;
        $my = array_sum($y) / $n;
        $num = $dx = $dy = 0;
        for ($i = 0; $i < $n; $i++) {
            $num += ($x[$i] - $mx) * ($y[$i] - $my);
            $dx  += ($x[$i] - $mx) ** 2;
            $dy  += ($y[$i] - $my) ** 2;
        }

        return ($dx > 0 && $dy > 0) ? round($num / sqrt($dx * $dy), 2) : null;
    }

    /** Années scolaires disponibles (ordre chronologique) */
    public function annees(): array
    {
        return Classe::query()->distinct()->orderBy('annee_scolaire')->pluck('annee_scolaire')->all();
    }

    public function estCourante(string $annee): bool
    {
        $annees = $this->annees();

        return $annee === end($annees);
    }

    /** Libellés des mois de l'année scolaire (septembre -> juillet) */
    public const MOIS = ['Sept.', 'Oct.', 'Nov.', 'Déc.', 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.'];

    /** Index du mois dans l'année scolaire (0 = septembre ... 10 = juillet), null si hors période */
    private function indexMois(string $annee, $date): ?int
    {
        $d = Carbon::parse($date);
        $k = ($d->year - (int) substr($annee, 0, 4)) * 12 + $d->month - 9;

        return ($k >= 0 && $k <= 10) ? $k : null;
    }

    /** Somme mensuelle (index 0..10) d'une collection [date, montant] pour une année scolaire */
    private function serieMensuelle($lignes, string $annee, string $champDate): array
    {
        $serie = array_fill(0, 11, 0.0);
        foreach ($lignes as $l) {
            if ($l->annee_scolaire !== $annee) {
                continue;
            }
            $k = $this->indexMois($annee, $l->{$champDate});
            if ($k !== null) {
                $serie[$k] += (float) $l->montant;
            }
        }

        return array_map(fn ($v) => round($v, 3), $serie);
    }

    // =====================================================================
    //  Dashboard 1 — Vue globale de l'établissement
    // =====================================================================

    public function general(string $annee): array
    {
        $classes = Classe::where('annee_scolaire', $annee)
            ->withCount(['eleves as effectif' => fn ($q) => $q->where('statut', 'actif')])
            ->orderBy('niveau')->orderBy('section')
            ->get();

        $effectif = (int) $classes->sum('effectif');
        $capacite = (int) $classes->sum('capacite');

        // Alertes : classes surchargées (> 100 %) ou sous-remplies (< 60 %)
        $alertes = $classes->map(function ($c) {
            $taux = $c->capacite > 0 ? round($c->effectif / $c->capacite * 100) : 0;

            return [
                'classe'   => "{$c->niveau} {$c->section}",
                'effectif' => $c->effectif,
                'capacite' => $c->capacite,
                'taux'     => $taux,
                'type'     => $taux > 100 ? 'surchargee' : ($taux < 60 ? 'sous-remplie' : null),
            ];
        })->filter(fn ($a) => $a['type'] !== null)->values();

        // Évolution des inscriptions par année
        $inscriptions = Inscription::query()
            ->select('annee_scolaire', 'type', 'statut', DB::raw('COUNT(*) as nb'))
            ->groupBy('annee_scolaire', 'type', 'statut')
            ->get();

        $evolution = [];
        foreach ($this->annees() as $a) {
            $lignes = $inscriptions->where('annee_scolaire', $a);
            $evolution[$a] = [
                'nouvelles'      => (int) $lignes->where('type', 'nouvelle')->sum('nb'),
                'reinscriptions' => (int) $lignes->where('type', 'reinscription')->sum('nb'),
                'departs'        => (int) $lignes->whereIn('statut', ['abandon', 'transfert'])->sum('nb'),
            ];
        }

        $sexe = Eleve::where('statut', 'actif')
            ->whereIn('classe_id', $classes->pluck('id'))
            ->select('sexe', DB::raw('COUNT(*) as nb'))->groupBy('sexe')
            ->pluck('nb', 'sexe');

        return [
            'kpi' => [
                'eleves'      => $effectif,
                'enseignants' => Enseignant::count(),
                'classes'     => $classes->count(),
                'capacite'    => $capacite,
                'occupation'  => $capacite > 0 ? round($effectif / $capacite * 100, 1) : 0,
                'ratio'       => Enseignant::count() > 0 ? round($effectif / Enseignant::count(), 1) : 0,
            ],
            'parNiveau' => $classes->groupBy('niveau')->map(fn ($g) => (int) $g->sum('effectif')),
            'classes'   => $classes->map(fn ($c) => [
                'label' => "{$c->niveau} {$c->section}", 'effectif' => $c->effectif, 'capacite' => $c->capacite,
            ])->values(),
            'alertes'   => $alertes,
            'evolution' => $evolution,
            'sexe'      => ['Garçons' => (int) ($sexe['M'] ?? 0), 'Filles' => (int) ($sexe['F'] ?? 0)],
        ];
    }

    // =====================================================================
    //  Dashboard 2 — Financier
    // =====================================================================

    public function financier(string $annee): array
    {
        $debut    = (int) substr($annee, 0, 4);
        $courante = $this->estCourante($annee);
        $ref      = $courante ? Carbon::today() : Carbon::create($debut + 1, 8, 31);

        // Grille tarifaire : total annuel et montant exigible (échéances passées) par niveau
        $frais          = Frais::where('annee_scolaire', $annee)->get()->groupBy('niveau');
        $totalNiveau    = $frais->map(fn ($g) => (float) $g->sum('montant'));
        $exigibleNiveau = $frais->map(fn ($g) => (float) $g->filter(fn ($f) => ! $f->echeance || $f->echeance->lte($ref))->sum('montant'));

        $inscrits = Inscription::with('classe:id,niveau')
            ->where('annee_scolaire', $annee)->where('statut', '!=', 'transfert')
            ->get(['id', 'eleve_id', 'classe_id']);

        $payes = Paiement::where('annee_scolaire', $annee)
            ->select('eleve_id', DB::raw('SUM(montant) as total'))
            ->groupBy('eleve_id')->pluck('total', 'eleve_id');

        $attendu = $exigible = 0;
        $parNiveau = [];
        $retards = [];
        foreach ($inscrits as $i) {
            $niv = $i->classe?->niveau;
            if (! $niv) {
                continue;
            }
            $du = $totalNiveau[$niv] ?? 0;
            $ex = $exigibleNiveau[$niv] ?? 0;
            $p  = (float) ($payes[$i->eleve_id] ?? 0);

            $attendu  += $du;
            $exigible += $ex;
            $parNiveau[$niv]['attendu'] = ($parNiveau[$niv]['attendu'] ?? 0) + $du;
            $parNiveau[$niv]['paye']    = ($parNiveau[$niv]['paye'] ?? 0) + $p;

            if ($ex - $p > 0.5) {
                $retards[$i->eleve_id] = ['retard' => round($ex - $p, 3), 'paye' => $p, 'du' => $du];
            }
        }
        ksort($parNiveau);

        $encaisse = (float) Paiement::where('annee_scolaire', $annee)->sum('montant');

        // Liste des 15 plus gros retards (avec parent à relancer)
        arsort($retards);
        uasort($retards, fn ($a, $b) => $b['retard'] <=> $a['retard']);
        $top = array_slice($retards, 0, 15, true);
        $eleves = Eleve::with(['classe', 'parents'])->whereIn('id', array_keys($top))->get()->keyBy('id');
        $listeRetards = collect($top)->map(fn ($r, $id) => $r + ['eleve' => $eleves[$id] ?? null])->filter(fn ($r) => $r['eleve'])->values();

        // Recettes / dépenses mensuelles + prévision saisonnière
        $paiements = Paiement::get(['annee_scolaire', 'date_paiement', 'montant']);
        $depenses  = Depense::get(['annee_scolaire', 'date_depense', 'montant']);
        $recettes  = $this->serieMensuelle($paiements, $annee, 'date_paiement');
        $sorties   = $this->serieMensuelle($depenses, $annee, 'date_depense');

        $prevision = array_fill(0, 11, null);
        $croissance = null;
        if ($courante) {
            $passees = array_filter($this->annees(), fn ($a) => $a < $annee);
            $historique = array_map(fn ($a) => $this->serieMensuelle($paiements, $a, 'date_paiement'), $passees);
            $kActuel = $this->indexMois($annee, Carbon::today()) ?? 0;

            if ($historique) {
                $moyenne = [];
                for ($k = 0; $k <= 10; $k++) {
                    $moyenne[$k] = array_sum(array_column($historique, $k)) / count($historique);
                }
                // Croissance = encaissé sur les mois terminés / moyenne historique sur les mêmes mois
                $nbMois = max(1, $kActuel);
                $histo = array_sum(array_slice($moyenne, 0, $nbMois));
                $actuel = array_sum(array_slice($recettes, 0, $nbMois));
                $croissance = $histo > 0 ? $actuel / $histo : 1;

                for ($k = $kActuel; $k <= 10; $k++) {
                    $prevision[$k] = round($moyenne[$k] * $croissance, 3);
                }
            }
        }

        $modes = Paiement::where('annee_scolaire', $annee)
            ->select('mode', DB::raw('SUM(montant) as total'))->groupBy('mode')->pluck('total', 'mode');

        return [
            'kpi' => [
                'attendu'     => round($attendu, 3),
                'encaisse'    => round($encaisse, 3),
                'reste'       => round(max(0, $attendu - $encaisse), 3),
                'taux'        => $attendu > 0 ? round($encaisse / $attendu * 100, 1) : 0,
                'tauxExigible'=> $exigible > 0 ? round(min(100, $encaisse / $exigible * 100), 1) : 100,
                'retard'      => round(array_sum(array_column($retards, 'retard')), 3),
                'nbRetards'   => count($retards),
            ],
            'mois'          => self::MOIS,
            'recettes'      => $recettes,
            'depenses'      => $sorties,
            'prevision'     => $prevision,
            'croissance'    => $croissance,
            'totalPrevu'    => $courante ? round(array_sum(array_slice($recettes, 0, $this->indexMois($annee, Carbon::today()) ?? 0)) + array_sum(array_filter($prevision)), 3) : null,
            'parNiveau'     => $parNiveau,
            'modes'         => $modes,
            'retards'       => $listeRetards,
            'courante'      => $courante,
        ];
    }

    // =====================================================================
    //  Dashboard 3 — Pédagogique
    // =====================================================================

    public function pedagogique(string $annee, ?int $trimestre): array
    {
        $moy     = $this->moyennesAnnee($annee);
        $trims   = array_keys($moy);
        $t       = ($trimestre && in_array($trimestre, $trims)) ? $trimestre : (end($trims) ?: 1);
        $cur     = $moy[$t] ?? [];
        $classes = Classe::where('annee_scolaire', $annee)->orderBy('niveau')->orderBy('section')->get()->keyBy('id');
        $noms    = Matiere::pluck('nom', 'id');

        $generales = collect($cur)->flatMap(fn ($r) => collect($r)->pluck('generale'))->filter(fn ($v) => $v !== null);
        $reussite  = fn ($vals) => $vals->count() ? round($vals->filter(fn ($v) => $v >= 10)->count() / $vals->count() * 100, 1) : 0;

        // Par classe
        $parClasse = $classes->map(function ($c) use ($cur, $reussite) {
            $vals = collect($cur[$c->id] ?? [])->pluck('generale')->filter(fn ($v) => $v !== null);

            return [
                'label'    => "{$c->niveau} {$c->section}",
                'moyenne'  => $vals->count() ? round($vals->avg(), 2) : null,
                'reussite' => $reussite($vals),
            ];
        })->values();

        // Classement des matières (toutes classes confondues, par nom de matière)
        $parMatiere = [];
        foreach ($cur as $resultats) {
            foreach ($resultats as $r) {
                foreach ($r['matieres'] as $mid => $v) {
                    $parMatiere[$noms[$mid] ?? $mid][] = $v;
                }
            }
        }
        $matieres = collect($parMatiere)->map(fn ($v, $nom) => [
            'nom'      => $nom,
            'moyenne'  => round(array_sum($v) / count($v), 2),
            'reussite' => round(count(array_filter($v, fn ($x) => $x >= 10)) / count($v) * 100, 1),
        ])->sortByDesc('moyenne')->values();

        // Évolution T1 -> T2 -> T3 par niveau
        $evolution = [];
        foreach ($moy as $tr => $parCl) {
            foreach ($parCl as $cid => $resultats) {
                $niv = $classes[$cid]->niveau ?? null;
                foreach ($resultats as $r) {
                    if ($niv && $r['generale'] !== null) {
                        $evolution[$niv][$tr][] = $r['generale'];
                    }
                }
            }
        }
        ksort($evolution);
        $evolution = collect($evolution)->map(fn ($parT) => collect([1, 2, 3])->mapWithKeys(fn ($tr) => [
            "T{$tr}" => isset($parT[$tr]) ? round(array_sum($parT[$tr]) / count($parT[$tr]), 2) : null,
        ]));

        // Élèves en difficulté (< 10) et en baisse (>= 2 points par rapport au trimestre précédent)
        $prev = $moy[$t - 1] ?? [];
        $suivi = [];
        foreach ($cur as $cid => $resultats) {
            foreach ($resultats as $eleveId => $r) {
                $avant = $prev[$cid][$eleveId]['generale'] ?? null;
                $baisse = ($avant !== null && $r['generale'] !== null) ? round($avant - $r['generale'], 2) : null;
                if ($r['generale'] !== null && ($r['generale'] < 10 || ($baisse !== null && $baisse >= 2))) {
                    $suivi[$eleveId] = ['classe' => $classes[$cid] ?? null, 'moyenne' => $r['generale'], 'rang' => $r['rang'], 'baisse' => $baisse];
                }
            }
        }
        uasort($suivi, fn ($a, $b) => $a['moyenne'] <=> $b['moyenne']);
        $eleves = Eleve::whereIn('id', array_keys($suivi))->get()->keyBy('id');
        $listeSuivi = collect($suivi)->map(fn ($s, $id) => $s + ['eleve' => $eleves[$id] ?? null])->filter(fn ($s) => $s['eleve'])->values();

        return [
            'trimestre'  => $t,
            'trimestres' => $trims,
            'kpi' => [
                'moyenne'     => $generales->count() ? round($generales->avg(), 2) : null,
                'reussite'    => $reussite($generales),
                'difficulte'  => $generales->filter(fn ($v) => $v < 10)->count(),
                'accompagner' => count($suivi),
                'evalues'     => $generales->count(),
            ],
            'parClasse'  => $parClasse,
            'matieres'   => $matieres,
            'evolution'  => $evolution,
            'suivi'      => $listeSuivi,
        ];
    }

    // =====================================================================
    //  Dashboard 4 — Absences et retards
    // =====================================================================

    public function absences(string $annee): array
    {
        $debut    = (int) substr($annee, 0, 4);
        $courante = $this->estCourante($annee);
        $ref      = $courante ? Carbon::today() : Carbon::create($debut + 1, 6, 20);
        $jours    = $this->joursScolaires(Carbon::create($debut, 9, 16), $ref);

        // Classe de chaque élève cette année-là (via les inscriptions : historique fiable)
        $inscriptions = Inscription::where('annee_scolaire', $annee)->pluck('classe_id', 'eleve_id');
        $classes = Classe::where('annee_scolaire', $annee)->orderBy('niveau')->orderBy('section')->get()->keyBy('id');
        $effectif = max(1, $inscriptions->count());

        $abs = Absence::where('annee_scolaire', $annee)->get(['eleve_id', 'date_abs', 'type', 'justifiee']);
        $absences = $abs->where('type', 'absence');
        $retards  = $abs->where('type', 'retard');

        // Évolution mensuelle
        $mensuel = ['absences' => array_fill(0, 11, 0), 'retards' => array_fill(0, 11, 0)];
        foreach ($abs as $a) {
            $k = $this->indexMois($annee, $a->date_abs);
            if ($k !== null) {
                $mensuel[$a->type === 'retard' ? 'retards' : 'absences'][$k]++;
            }
        }

        // Par classe (absences pour 10 élèves, pour comparer des classes de tailles différentes)
        $parEleve = $absences->groupBy('eleve_id')->map->count();
        $parClasse = $classes->map(function ($c) use ($inscriptions, $parEleve) {
            $ids = $inscriptions->filter(fn ($cid) => (int) $cid === (int) $c->id)->keys();
            $nb  = $ids->sum(fn ($id) => $parEleve[$id] ?? 0);

            return ['label' => "{$c->niveau} {$c->section}", 'total' => $nb, 'pour10' => $ids->count() ? round($nb / $ids->count() * 10, 1) : 0];
        })->values();

        // Corrélation absences <-> moyenne annuelle
        $moyennes = $this->moyennesAnnuelles($annee);
        $points = [];
        foreach ($moyennes as $eleveId => $m) {
            $points[] = ['x' => (int) ($parEleve[$eleveId] ?? 0), 'y' => $m];
        }
        $r = $this->pearson(array_column($points, 'x'), array_column($points, 'y'));

        // Absences répétées non justifiées (>= 5)
        $repetees = $absences->where('justifiee', false)->groupBy('eleve_id')->map->count()->filter(fn ($n) => $n >= 5)->sortDesc();
        $eleves = Eleve::with('classe')->whereIn('id', $repetees->keys())->get()->keyBy('id');
        $listeRepetees = $repetees->take(20)->map(fn ($n, $id) => [
            'eleve' => $eleves[$id] ?? null, 'nb' => $n, 'moyenne' => $moyennes[$id] ?? null,
        ])->filter(fn ($l) => $l['eleve'])->values();

        return [
            'kpi' => [
                'absences'    => $absences->count(),
                'retards'     => $retards->count(),
                'justifiees'  => $absences->count() ? round($absences->where('justifiee', true)->count() / $absences->count() * 100, 1) : 0,
                'taux'        => round($absences->count() / ($effectif * $jours) * 100, 2),
                'parEleve'    => round($absences->count() / $effectif, 1),
                'jours'       => $jours,
            ],
            'mois'         => self::MOIS,
            'mensuel'      => $mensuel,
            'justif'       => ['Justifiées' => $absences->where('justifiee', true)->count(), 'Non justifiées' => $absences->where('justifiee', false)->count()],
            'parClasse'    => $parClasse,
            'points'       => $points,
            'correlation'  => $r,
            'repetees'     => $listeRepetees,
        ];
    }

    // =====================================================================
    //  Outils communs aux dashboards 9 et 10
    // =====================================================================

    /** Retard de paiement par élève : [eleve_id => ['retard' => x, 'exigible' => y]] */
    public function retardsParEleve(string $annee): array
    {
        $debut = (int) substr($annee, 0, 4);
        $ref = $this->estCourante($annee) ? Carbon::today() : Carbon::create($debut + 1, 8, 31);
        $exigibleNiveau = Frais::where('annee_scolaire', $annee)->get()->groupBy('niveau')
            ->map(fn ($g) => (float) $g->filter(fn ($f) => ! $f->echeance || $f->echeance->lte($ref))->sum('montant'));
        $payes = Paiement::where('annee_scolaire', $annee)
            ->select('eleve_id', DB::raw('SUM(montant) as total'))->groupBy('eleve_id')->pluck('total', 'eleve_id');

        $res = [];
        foreach (Inscription::with('classe:id,niveau')->where('annee_scolaire', $annee)->get(['eleve_id', 'classe_id']) as $i) {
            $ex = $exigibleNiveau[$i->classe?->niveau] ?? 0;
            $r = $ex - (float) ($payes[$i->eleve_id] ?? 0);
            if ($r > 0.5) {
                $res[$i->eleve_id] = ['retard' => round($r, 3), 'exigible' => $ex];
            }
        }

        return $res;
    }

    /** Régression linéaire (moindres carrés) : y = a*x + b. Retourne [a, b] */
    private function regression(array $x, array $y): array
    {
        $n = count($x);
        if ($n < 2) {
            return [0, $y[0] ?? 0];
        }
        $mx = array_sum($x) / $n;
        $my = array_sum($y) / $n;
        $num = $den = 0;
        for ($i = 0; $i < $n; $i++) {
            $num += ($x[$i] - $mx) * ($y[$i] - $my);
            $den += ($x[$i] - $mx) ** 2;
        }
        $a = $den > 0 ? $num / $den : 0;

        return [$a, $my - $a * $mx];
    }

    // =====================================================================
    //  Dashboard 9 — Early Warning System
    // =====================================================================

    public function risques(): array
    {
        $annees  = $this->annees();
        $annee   = end($annees);
        $prec    = count($annees) > 1 ? $annees[count($annees) - 2] : null;

        $moy     = $this->moyennesAnnee($annee);
        $trims   = array_keys($moy);
        $t       = end($trims) ?: null;
        $cur     = $t ? $moy[$t] : [];
        $avant   = ($t && isset($moy[$t - 1])) ? $moy[$t - 1] : [];
        $annuellesPrec = $prec ? $this->moyennesAnnuelles($prec) : [];

        $absNJ   = Absence::where('annee_scolaire', $annee)->where('type', 'absence')->where('justifiee', false)
            ->select('eleve_id', DB::raw('COUNT(*) as nb'))->groupBy('eleve_id')->pluck('nb', 'eleve_id');
        $retards = $this->retardsParEleve($annee);

        $eleves = Eleve::with(['classe', 'parents'])->where('statut', 'actif')
            ->whereIn('classe_id', Classe::where('annee_scolaire', $annee)->pluck('id'))->get();

        $liste = [];
        foreach ($eleves as $e) {
            $r = $cur[$e->classe_id][$e->id] ?? null;
            $m = $r['generale'] ?? null;

            // Référence pour mesurer la baisse : trimestre précédent, sinon moyenne de l'année dernière
            $ref = $avant[$e->classe_id][$e->id]['generale'] ?? ($annuellesPrec[$e->id] ?? null);
            $baisse = ($m !== null && $ref !== null) ? round($ref - $m, 2) : null;
            $nbAbs = (int) ($absNJ[$e->id] ?? 0);
            $retard = $retards[$e->id] ?? null;

            $pts = [
                'resultats' => $m !== null && $m < 10 ? min(40, round((10 - $m) * 8)) : 0,
                'baisse'    => $baisse !== null && $baisse >= 1 ? min(20, round($baisse * 6)) : 0,
                'absences'  => min(25, $nbAbs * 5),
                'impayes'   => $retard ? min(15, round($retard['retard'] / max(1, $retard['exigible']) * 30)) : 0,
            ];
            $score = min(100, array_sum($pts));
            if ($score < 25) {
                continue;
            }

            $flags = [
                'echec'    => $m !== null && $m < 10,
                'abandon'  => $nbAbs >= 3 && (($m !== null && $m < 10) || ($baisse ?? 0) >= 2),
                'cumul'    => $nbAbs >= 2 && ($baisse ?? 0) >= 1.5,
                'impaye'   => $retard !== null,
            ];

            $actions = [];
            if ($flags['echec'] || ($baisse ?? 0) >= 2) $actions[] = 'Soutien pédagogique';
            if ($nbAbs >= 3) $actions[] = 'Entretien assiduité avec la famille';
            if ($flags['abandon']) $actions[] = 'Suivi rapproché (risque de décrochage)';
            if ($flags['impaye']) $actions[] = 'Relance / échéancier de paiement';

            $liste[] = [
                'eleve' => $e, 'score' => $score, 'pts' => $pts, 'moyenne' => $m, 'baisse' => $baisse,
                'absences' => $nbAbs, 'retard' => $retard['retard'] ?? 0, 'flags' => $flags, 'actions' => $actions,
                'niveau' => $score >= 60 ? 'critique' : ($score >= 40 ? 'eleve' : 'modere'),
            ];
        }
        usort($liste, fn ($a, $b) => $b['score'] <=> $a['score']);
        $liste = collect($liste);

        return [
            'annee'     => $annee,
            'trimestre' => $t,
            'kpi' => [
                'critique' => $liste->where('niveau', 'critique')->count(),
                'eleve'    => $liste->where('niveau', 'eleve')->count(),
                'modere'   => $liste->where('niveau', 'modere')->count(),
                'echec'    => $liste->filter(fn ($l) => $l['flags']['echec'])->count(),
                'abandon'  => $liste->filter(fn ($l) => $l['flags']['abandon'])->count(),
                'cumul'    => $liste->filter(fn ($l) => $l['flags']['cumul'])->count(),
                'impaye'   => $liste->filter(fn ($l) => $l['flags']['impaye'])->count(),
                'total'    => $eleves->count(),
            ],
            'liste' => $liste,
        ];
    }

    // =====================================================================
    //  Dashboard 10 — Stratégique : comparaison, prévisions, scénarios, recommandations
    // =====================================================================

    public function strategique(): array
    {
        $annees = $this->annees();
        $courante = end($annees);
        $debut = (int) substr($courante, 0, 4);

        // --- Historique par année
        $historique = [];
        foreach ($annees as $i => $a) {
            $effectif = Inscription::where('annee_scolaire', $a)->where('statut', '!=', 'transfert')->count();
            $annuelles = $this->moyennesAnnuelles($a);
            $recettes = (float) Paiement::where('annee_scolaire', $a)->sum('montant');
            $depenses = (float) Depense::where('annee_scolaire', $a)->sum('montant');

            if ($a === $courante) {
                // Année en cours : projection sur 10 mois à partir des mois écoulés
                $fin = $this->financier($a);
                $recettes = $fin['totalPrevu'] ?? $recettes;
                $moisEcoules = max(1, ($this->indexMois($a, Carbon::today()) ?? 0) + 1);
                $depenses = round($depenses / $moisEcoules * 10, 3);
            }

            $historique[$a] = [
                'x'        => $i,
                'effectif' => $effectif,
                'nouveaux' => Inscription::where('annee_scolaire', $a)->where('type', 'nouvelle')->count(),
                'departs'  => Inscription::where('annee_scolaire', $a)->whereIn('statut', ['abandon', 'transfert'])->count(),
                'moyenne'  => $annuelles ? round(array_sum($annuelles) / count($annuelles), 2) : null,
                'reussite' => $annuelles ? round(count(array_filter($annuelles, fn ($v) => $v >= 10)) / count($annuelles) * 100, 1) : null,
                'recettes' => round($recettes, 3),
                'depenses' => round($depenses, 3),
                'estime'   => $a === $courante,
            ];
        }

        // --- Méthode 1 : régression linéaire sur les effectifs
        $xs = array_column($historique, 'x');
        [$a, $b] = $this->regression($xs, array_column($historique, 'effectif'));
        $prevRegression = max(0, (int) round($a * count($annees) + $b));

        // --- Méthode 2 : flux de cohortes
        //  élèves actifs non diplômables (niveaux 1 à 5) + élèves de 6e qui redoublent (estimé)
        //  + nouvelle cohorte de 1ère (moyenne historique) - départs (taux moyen)
        $classesCour = Classe::where('annee_scolaire', $courante)->pluck('niveau', 'id');
        $actifs = Eleve::where('statut', 'actif')->whereIn('classe_id', $classesCour->keys())->get(['id', 'classe_id']);
        $hors6 = $actifs->filter(fn ($e) => ($classesCour[$e->classe_id] ?? '') !== '6eme')->count();
        $en6 = $actifs->count() - $hors6;
        $nouveauxMoy = array_sum(array_column($historique, 'nouveaux')) / max(1, count($historique));
        $tauxDepart = array_sum(array_column($historique, 'departs')) / max(1, array_sum(array_column($historique, 'effectif')));
        $prevCohortes = (int) round(($hors6 + $en6 * 0.1 + $nouveauxMoy) * (1 - $tauxDepart));

        $prevision = (int) round(($prevRegression + $prevCohortes) / 2);

        // --- Recettes / dépenses N+1
        $fraisMoyen = Frais::where('annee_scolaire', $courante)->get()->groupBy('niveau')->map->sum('montant')->avg() ?: 0;
        $tauxRecouvrement = ($r = $this->financier($courante)['kpi']['tauxExigible']) > 0 ? $r / 100 : 0.95;
        [$ad, $bd] = $this->regression($xs, array_column($historique, 'depenses'));
        $prevDepenses = max(0, round($ad * count($annees) + $bd, 3));

        // --- Ressources actuelles
        $nbEnseignants = Enseignant::count();
        $capaciteMoy = Classe::where('annee_scolaire', $courante)->avg('capacite') ?: 26;
        $nbSalles = Salle::where('disponible', true)->count();
        $ratioCible = 20; // élèves par enseignant visé

        // --- Recommandations automatiques (règles de décision)
        $reco = $this->recommandations($courante, $prevision, $capaciteMoy, $nbSalles);

        return [
            'courante'   => $courante,
            'suivante'   => ($debut + 1) . '-' . ($debut + 2),
            'historique' => $historique,
            'prevision'  => [
                'regression' => $prevRegression,
                'pente'      => round($a, 1),
                'cohortes'   => $prevCohortes,
                'retenue'    => $prevision,
                'depenses'   => $prevDepenses,
            ],
            'base' => [
                'effectif'     => $prevision,
                'fraisMoyen'   => round($fraisMoyen * 1.05, 3), // hausse tarifaire habituelle +5 %
                'recouvrement' => round($tauxRecouvrement * 100, 1),
                'depenses'     => $prevDepenses,
                'capacite'     => round($capaciteMoy),
                'ratio'        => $ratioCible,
                'enseignants'  => $nbEnseignants,
                'salles'       => $nbSalles,
            ],
            'recommandations' => $reco,
        ];
    }

    private function recommandations(string $annee, int $prevision, float $capaciteMoy, int $nbSalles): array
    {
        $reco = [];
        $g = $this->general($annee);
        $f = $this->financier($annee);
        $p = $this->pedagogique($annee, null);
        $abs = $this->absences($annee);
        $risques = $this->risques();

        foreach ($g['alertes']->where('type', 'surchargee') as $al) {
            $reco[] = ['danger', 'people', "Classe {$al['classe']} surchargée ({$al['taux']} %) : ouvrir une section supplémentaire ou rééquilibrer les effectifs."];
        }
        $classesNecessaires = (int) ceil($prevision / max(1, $capaciteMoy));
        if ($classesNecessaires > $nbSalles) {
            $reco[] = ['danger', 'building', "Prévision {$prevision} élèves : {$classesNecessaires} classes nécessaires pour {$nbSalles} salles disponibles. Prévoir des salles supplémentaires."];
        }
        if ($f['kpi']['tauxExigible'] < 95) {
            $reco[] = ['warning', 'cash-coin', "Recouvrement des échéances passées à {$f['kpi']['tauxExigible']} % : relancer les {$f['kpi']['nbRetards']} familles en retard et proposer des échéanciers."];
        }
        if (($abs['correlation'] ?? 0) <= -0.3) {
            $reco[] = ['warning', 'calendar-x', 'Les absences pèsent sur les résultats (r = ' . number_format($abs['correlation'], 2, ',', '') . ') : mettre en place un plan d\'assiduité (appel systématique, entretiens familles).'];
        }
        $derniere = $p['matieres']->last();
        if ($derniere && $derniere['moyenne'] < 12) {
            $reco[] = ['info', 'book', "Matière la plus faible : {$derniere['nom']} ({$derniere['moyenne']}/20). Organiser des séances de soutien ciblées."];
        }
        if ($risques['kpi']['critique'] > 0) {
            $reco[] = ['danger', 'exclamation-triangle', "{$risques['kpi']['critique']} élève(s) en risque critique : intervention précoce (voir Early Warning)."];
        }
        foreach ($this->chargeEnseignants($annee) as $c) {
            if ($c['heures'] > $c['max']) {
                $reco[] = ['warning', 'person-badge', "{$c['nom']} est en surcharge ({$c['heures']} h pour {$c['max']} h max) : répartir une partie des cours."];
            } elseif ($c['heures'] < $c['max'] * 0.6) {
                $reco[] = ['info', 'person-badge', "{$c['nom']} est en sous-charge ({$c['heures']} h / {$c['max']} h) : possibilité de lui confier du soutien."];
            }
        }
        $salleVides = Salle::where('disponible', true)->whereDoesntHave('creneaux')->pluck('nom');
        if ($salleVides->isNotEmpty()) {
            $reco[] = ['secondary', 'door-open', 'Salles jamais utilisées dans l\'emploi du temps : ' . $salleVides->join(', ') . '. Les exploiter pour le soutien ou les activités.'];
        }

        return $reco;
    }

    /** Heures hebdomadaires de chaque enseignant (emploi du temps de l'année) */
    public function chargeEnseignants(string $annee): array
    {
        $heures = [];
        foreach (Creneau::where('annee_scolaire', $annee)->get(['enseignant_id', 'heure_debut', 'heure_fin']) as $c) {
            [$h1, $m1] = array_map('intval', explode(':', $c->heure_debut));
            [$h2, $m2] = array_map('intval', explode(':', $c->heure_fin));
            $heures[$c->enseignant_id] = ($heures[$c->enseignant_id] ?? 0) + (($h2 * 60 + $m2) - ($h1 * 60 + $m1)) / 60;
        }

        return Enseignant::with('user')->get()->map(fn ($e) => [
            'nom' => $e->user->name, 'heures' => round($heures[$e->id] ?? 0, 1), 'max' => $e->heures_max,
        ])->all();
    }
}
