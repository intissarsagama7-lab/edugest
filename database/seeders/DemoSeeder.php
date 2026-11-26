<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Step 7 — Données de démonstration (100 % fictives) pour 2 écoles et 3 années scolaires.
 *
 * - Progression réaliste des élèves (admis, redoublants, abandons, transferts, diplômés, nouveaux).
 * - Notes corrélées au niveau de l'élève et à ses absences ; ~10 % d'élèves "à risque" en baisse.
 * - Paiements : familles régulières, en retard et mauvais payeurs.
 * - Emploi du temps de l'année courante sans conflit.
 * - Messages, annonces, réclamations, dépenses, absences enseignants.
 *
 * Insertion directe (DB::table) pour la rapidité : pas de journalisation d'audit sur ces données.
 * Mot de passe de TOUS les comptes : Demo@2026
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo@2026';

    private const ANNEES   = ['2024-2025', '2025-2026', '2026-2027'];
    private const NIVEAUX  = ['1ere', '2eme', '3eme', '4eme', '5eme', '6eme'];
    private const SECTIONS = ['A', 'B'];
    private const SLOTS    = [['08:00', '09:00'], ['09:00', '10:00'], ['10:00', '11:00'], ['11:00', '12:00'], ['14:00', '15:00'], ['15:00', '16:00']];

    // nom => [coefficient, heures/semaine, niveaux concernés (null = tous), enseignant]
    private const MATIERES = [
        'Arabe'              => [2,   6, null, 'titulaire'],
        'Mathématiques'      => [2,   5, null, 'titulaire'],
        'Éveil scientifique' => [1,   2, null, 'titulaire'],
        'Français'           => [1.5, 4, null, 'fr'],
        'Anglais'            => [1,   2, ['4eme', '5eme', '6eme'], 'ang'],
    ];

    // Évaluations par trimestre : [type, titre, mois, jour]
    private const EVALS = [
        1 => [['controle', 'Contrôle 1', 10, 20], ['controle', 'Contrôle 2', 11, 18], ['examen', 'Examen du 1er trimestre', 12, 15]],
        2 => [['controle', 'Contrôle 1', 1, 26], ['controle', 'Contrôle 2', 2, 23], ['examen', 'Examen du 2e trimestre', 3, 20]],
        3 => [['controle', 'Contrôle 1', 4, 20], ['controle', 'Contrôle 2', 5, 18], ['examen', 'Examen du 3e trimestre', 6, 10]],
    ];

    private const ECOLES = [
        [
            'nom' => 'École Primaire Les Oliviers', 'slug' => 'oliviers', 'ville' => 'Sousse',
            'adresse' => 'Avenue des Oliviers, Sousse', 'tel' => '73 000 001',
            'capacite' => 26, 'taille' => [20, 28], 'tarifs' => [120, 450, 450, 350],
            'villes' => ['Sousse' => 55, 'Hammam Sousse' => 12, 'Msaken' => 10, 'Akouda' => 8, 'Kalâa Kebira' => 8, 'Monastir' => 7],
        ],
        [
            'nom' => 'École Primaire El Amal', 'slug' => 'amal', 'ville' => 'Monastir',
            'adresse' => 'Rue de l\'Espoir, Monastir', 'tel' => '73 000 002',
            'capacite' => 25, 'taille' => [14, 24], 'tarifs' => [100, 380, 380, 300],
            'villes' => ['Monastir' => 50, 'Ksar Hellal' => 14, 'Moknine' => 12, 'Jemmal' => 10, 'Sahline' => 8, 'Sousse' => 6],
        ],
    ];

    private const PRENOMS_M = ['Ahmed', 'Mohamed', 'Youssef', 'Aziz', 'Rayen', 'Iyed', 'Adam', 'Amine', 'Skander', 'Hamza', 'Omar', 'Yassine', 'Mehdi', 'Fares', 'Ilyes', 'Karim', 'Nour', 'Wassim', 'Ghassen', 'Anas', 'Elyes', 'Seif', 'Taha', 'Malek'];
    private const PRENOMS_F = ['Sarra', 'Yasmine', 'Mariem', 'Eya', 'Nour', 'Lina', 'Malek', 'Rania', 'Ines', 'Amira', 'Farah', 'Aya', 'Salma', 'Chaima', 'Hiba', 'Rim', 'Asma', 'Emna', 'Jihen', 'Lilia', 'Meriem', 'Islem', 'Tasnim', 'Alaa'];
    private const NOMS      = ['Ben Ali', 'Trabelsi', 'Jaziri', 'Gharbi', 'Hammami', 'Bouazizi', 'Mejri', 'Sassi', 'Chaabane', 'Karray', 'Ayari', 'Dridi', 'Mansouri', 'Ben Salah', 'Jlassi', 'Zouari', 'Khelifi', 'Hamdi', 'Ferchichi', 'Belhaj', 'Ouertani', 'Saidi', 'Rekik', 'Masmoudi', 'Ben Amor', 'Laabidi', 'Nasri', 'Tlili', 'Baccouche', 'Guesmi'];

    private Carbon $today;
    private string $now;
    private string $hash;

    // État de l'école en cours
    private array $cfg;
    private int $ecoleId;
    private int $adminId;
    private int $directeurId;
    private int $comptableId;
    private array $st = [];            // élèves : id => infos
    private array $classes = [];       // [annee][niveau][section] => classe_id
    private array $titulaires = [];    // [niveau][section] => enseignant_id
    private array $profs = [];         // 'fr1', 'fr2', 'ang' => enseignant_id
    private array $ensUser = [];       // enseignant_id => user_id
    private array $matieres = [];      // [niveau][nom] => matiere_id
    private array $salleClasse = [];   // [niveau][section] => salle_id
    private array $affEns = [];        // [classe_id][matiere_id] => enseignant_id
    private array $creneauxIdx = [];   // [classe_id][jour] => [creneau_id, ...]
    private array $parents = [];       // [[parent_id, nom], ...]
    private int $seqEleve = 0;
    private int $seqParent = 0;
    private int $seqEns = 0;

    public function run(): void
    {
        mt_srand(2026);
        $this->today = Carbon::today();
        $this->now   = now()->toDateTimeString();
        $this->hash  = Hash::make(self::PASSWORD); // un seul hash (bcrypt est lent)

        foreach (self::ECOLES as $cfg) {
            DB::transaction(fn () => $this->seedEcole($cfg));
            $this->command?->info("École « {$cfg['nom']} » : " . count($this->st) . ' élèves générés.');
        }
    }

    // =====================================================================
    //  École
    // =====================================================================

    private function seedEcole(array $cfg): void
    {
        $this->reset($cfg);
        $slug = $cfg['slug'];

        $this->ecoleId = DB::table('ecoles')->insertGetId([
            'nom' => $cfg['nom'], 'ville' => $cfg['ville'], 'adresse' => $cfg['adresse'],
            'telephone' => $cfg['tel'], 'email' => "contact@{$slug}.demo",
            'capacite_totale' => 12 * $cfg['capacite'], 'annee_scolaire_courante' => self::ANNEES[2],
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);

        // Personnel administratif
        $this->adminId     = $this->user('admin', "admin@{$slug}.demo", 'Admin Démo');
        $this->directeurId = $this->user('directeur', "directeur@{$slug}.demo", 'Directeur Démo');
        $this->comptableId = $this->user('comptable', "comptable@{$slug}.demo", 'Comptable Démo');

        $this->creerEnseignants();
        $this->creerSalles();
        $this->creerMatieres();

        // Simulation année par année
        $continuent = [];
        foreach (self::ANNEES as $yi => $annee) {
            $continuent = $this->simulerAnnee($yi, $annee, $continuent);
        }

        // État final des élèves
        foreach ($this->st as $id => $e) {
            DB::table('eleves')->where('id', $id)->update(['classe_id' => $e['classe'], 'statut' => $e['statut']]);
        }

        $this->comptesDemo();
        $this->communicationAnneeCourante();
        $this->depenses();
        $this->absencesEnseignants();
    }

    private function reset(array $cfg): void
    {
        $this->cfg = $cfg;
        $this->st = $this->classes = $this->titulaires = $this->profs = $this->ensUser = [];
        $this->matieres = $this->salleClasse = $this->affEns = $this->creneauxIdx = $this->parents = [];
        $this->seqEleve = $this->seqParent = $this->seqEns = 0;
    }

    private function creerEnseignants(): void
    {
        $slug = $this->cfg['slug'];

        foreach (self::NIVEAUX as $niv) {
            foreach (self::SECTIONS as $sec) {
                $demo = $niv === '6eme' && $sec === 'A';
                $this->titulaires[$niv][$sec] = $this->enseignant(
                    $demo ? "enseignant@{$slug}.demo" : null,
                    $demo ? 'Enseignant Démo' : null,
                    'Enseignement général', 24
                );
            }
        }

        $this->profs['fr1'] = $this->enseignant(null, null, 'Français', 20);   // 24 h prévues => surcharge
        $this->profs['fr2'] = $this->enseignant(null, null, 'Français', 24);
        $this->profs['ang'] = $this->enseignant(null, null, 'Anglais', 24);    // 12 h prévues => sous-charge
    }

    private function enseignant(?string $email, ?string $nom, string $specialite, int $heuresMax): int
    {
        $this->seqEns++;
        $email ??= "enseignant{$this->seqEns}@{$this->cfg['slug']}.demo";
        $nom   ??= $this->pick($this->chance(0.5) ? self::PRENOMS_M : self::PRENOMS_F) . ' ' . $this->pick(self::NOMS);

        $userId = $this->user('enseignant', $email, $nom);
        $ensId = DB::table('enseignants')->insertGetId([
            'ecole_id' => $this->ecoleId, 'user_id' => $userId, 'specialite' => $specialite,
            'heures_max' => $heuresMax,
            'date_embauche' => Carbon::create($this->rnd(2008, 2023), $this->rnd(9, 10), $this->rnd(1, 28))->toDateString(),
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        $this->ensUser[$ensId] = $userId;

        return $ensId;
    }

    private function creerSalles(): void
    {
        $n = 0;
        foreach (self::NIVEAUX as $niv) {
            foreach (self::SECTIONS as $sec) {
                $n++;
                $this->salleClasse[$niv][$sec] = DB::table('salles')->insertGetId([
                    'ecole_id' => $this->ecoleId, 'nom' => 'Salle ' . (100 + $n), 'capacite' => 30, 'disponible' => true,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }
        // Salles spécialisées non utilisées dans l'emploi du temps => "sous-utilisées" (Dashboard 8)
        foreach (['Salle informatique' => 20, 'Bibliothèque' => 25, 'Salle polyvalente' => 60] as $nom => $cap) {
            DB::table('salles')->insert([
                'ecole_id' => $this->ecoleId, 'nom' => $nom, 'capacite' => $cap, 'disponible' => true,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }
    }

    private function creerMatieres(): void
    {
        foreach (self::NIVEAUX as $niv) {
            foreach (self::MATIERES as $nom => [$coef, , $niveaux]) {
                if ($niveaux !== null && ! in_array($niv, $niveaux)) {
                    continue;
                }
                $this->matieres[$niv][$nom] = DB::table('matieres')->insertGetId([
                    'ecole_id' => $this->ecoleId, 'nom' => $nom, 'coefficient' => $coef, 'niveau' => $niv,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }
    }

    private function profPour(string $matiere, int $ni, string $sec): int
    {
        return match (self::MATIERES[$matiere][3]) {
            'titulaire' => $this->titulaires[self::NIVEAUX[$ni]][$sec],
            'fr'        => $ni <= 2 ? $this->profs['fr1'] : $this->profs['fr2'],
            'ang'       => $this->profs['ang'],
        };
    }

    // =====================================================================
    //  Une année scolaire
    // =====================================================================

    /** @return array élèves qui continuent l'année suivante (id => nouveau niveau) */
    private function simulerAnnee(int $yi, string $annee, array $continuent): array
    {
        $courante = $yi === count(self::ANNEES) - 1;
        $debut    = 2024 + $yi;

        // --- Classes + affectations
        foreach (self::NIVEAUX as $ni => $niv) {
            foreach (self::SECTIONS as $sec) {
                $cid = DB::table('classes')->insertGetId([
                    'ecole_id' => $this->ecoleId, 'niveau' => $niv, 'section' => $sec,
                    'capacite' => $this->cfg['capacite'], 'annee_scolaire' => $annee,
                    'titulaire_id' => $this->titulaires[$niv][$sec],
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
                $this->classes[$yi][$niv][$sec] = $cid;

                $rows = [];
                foreach ($this->matieres[$niv] as $nom => $mid) {
                    $ens = $this->profPour($nom, $ni, $sec);
                    $this->affEns[$cid][$mid] = $ens;
                    $rows[] = [
                        'ecole_id' => $this->ecoleId, 'enseignant_id' => $ens, 'classe_id' => $cid, 'matiere_id' => $mid,
                        'annee_scolaire' => $annee, 'created_at' => $this->now, 'updated_at' => $this->now,
                    ];
                }
                DB::table('affectations')->insert($rows);
            }
        }

        // --- Grille tarifaire (+5 % par an)
        $frais = [];
        $echeances = [
            ['inscription', 'Inscription ' . $annee, Carbon::create($debut, 9, 1)],
            ['tranche', 'Tranche 1', Carbon::create($debut, 10, 15)],
            ['tranche', 'Tranche 2', Carbon::create($debut + 1, 1, 15)],
            ['tranche', 'Tranche 3', Carbon::create($debut + 1, 4, 15)],
        ];
        foreach (self::NIVEAUX as $ni => $niv) {
            foreach ($echeances as $k => [$type, $libelle, $date]) {
                $montant = round($this->cfg['tarifs'][$k] * (1 + 0.05 * $yi) * (1 + 0.03 * $ni), 0);
                $frais[$niv][$k] = [
                    'id' => DB::table('frais')->insertGetId([
                        'ecole_id' => $this->ecoleId, 'annee_scolaire' => $annee, 'niveau' => $niv, 'type' => $type,
                        'libelle' => $libelle, 'montant' => $montant, 'echeance' => $date->toDateString(),
                        'created_at' => $this->now, 'updated_at' => $this->now,
                    ]),
                    'montant' => $montant, 'echeance' => $date,
                ];
            }
        }

        // --- Effectifs : élèves qui continuent + nouveaux
        $parNiveau = array_fill(0, 6, []);
        foreach ($continuent as $id => $ni) {
            $parNiveau[$ni][] = $id;
        }
        [$min, $max] = $this->cfg['taille'];
        foreach (range(0, 5) as $ni) {
            if ($yi === 0) {
                $nouveaux = $this->rnd(2 * $min, 2 * $max);
            } elseif ($ni === 0) {
                // 1ère année : effectif cible, en tenant compte des redoublants déjà présents
                $nouveaux = max(0, $this->rnd(2 * $min, 2 * $max) - count($parNiveau[0]));
            } else {
                $nouveaux = $this->rnd(0, 3);
            }
            for ($i = 0; $i < $nouveaux; $i++) {
                $parNiveau[$ni][] = $this->nouvelEleve($ni, $yi);
            }
        }

        // --- Répartition dans les sections
        $roster = [];
        foreach ($parNiveau as $ni => $ids) {
            shuffle($ids);
            foreach ($ids as $i => $id) {
                $sec = self::SECTIONS[$i % 2];
                $cid = $this->classes[$yi][self::NIVEAUX[$ni]][$sec];
                $roster[$cid][] = $id;
                $this->st[$id]['ni'] = $ni;
                $this->st[$id]['classe'] = $cid;
                $this->st[$id]['sumW'] = 0;
                $this->st[$id]['w'] = 0;
            }
        }

        if ($courante) {
            $this->emploiDuTemps($yi, $annee);
        }

        // --- Absences (avant les notes : elles pèsent sur les résultats)
        $fraction = 1;
        if ($courante) {
            $d = Carbon::create($debut, 9, 16);
            $fraction = max(0.05, min(1, $d->diffInDays($this->today) / $d->diffInDays(Carbon::create($debut + 1, 6, 20))));
        }
        foreach ($roster as $cid => $ids) {
            foreach ($ids as $id) {
                $this->absencesEleve($id, $cid, $yi, $annee, $courante, $fraction);
            }
        }

        // --- Évaluations + notes
        foreach ($this->classes[$yi] as $niv => $secs) {
            foreach ($secs as $sec => $cid) {
                $this->notesClasse($cid, $niv, $roster[$cid] ?? [], $yi, $annee, $courante);
            }
        }

        // --- Paiements
        foreach ($roster as $cid => $ids) {
            foreach ($ids as $id) {
                $this->paiementsEleve($id, $frais[self::NIVEAUX[$this->st[$id]['ni']]], $yi, $annee, $courante);
            }
        }

        // --- Décisions de fin d'année + inscriptions
        $suivants = [];
        $inscriptions = [];
        foreach ($roster as $cid => $ids) {
            foreach ($ids as $id) {
                $e = &$this->st[$id];
                $statutInsc = 'validee';
                $moy = $e['w'] > 0 ? $e['sumW'] / $e['w'] : 10;
                $nbAbs = $e['abs'][$yi] ?? 0;

                if ($courante) {
                    if ($e['decline'] && $this->chance(0.12)) {
                        $e['statut'] = 'abandon';
                        $statutInsc = 'abandon';
                    }
                } else {
                    $pAbandon = 0.015 + ($moy < 9 ? 0.07 : 0) + ($nbAbs > 12 ? 0.08 : 0);
                    if ($this->chance($pAbandon)) {
                        $e['statut'] = 'abandon';
                        $statutInsc = 'abandon';
                    } elseif ($this->chance(0.02)) {
                        $e['statut'] = 'transfere';
                        $statutInsc = 'transfert';
                    } elseif ($moy >= 10) {
                        if ($e['ni'] === 5) {
                            $e['statut'] = 'diplome';
                        } else {
                            $suivants[$id] = $e['ni'] + 1;
                        }
                    } else {
                        $suivants[$id] = $e['ni']; // redoublement
                    }
                }

                $inscriptions[] = [
                    'ecole_id' => $this->ecoleId, 'eleve_id' => $id, 'classe_id' => $cid, 'annee_scolaire' => $annee,
                    'type' => $e['premiere'] === $yi ? 'nouvelle' : 'reinscription', 'statut' => $statutInsc,
                    'date_inscription' => Carbon::create($debut, $e['premiere'] === $yi ? $this->rnd(6, 9) : 9, $this->rnd(1, 15))->toDateString(),
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ];
                unset($e);
            }
        }
        $this->bulk('inscriptions', $inscriptions);

        return $suivants;
    }

    private function nouvelEleve(int $ni, int $yi): int
    {
        $slug  = $this->cfg['slug'];
        $debut = 2024 + $yi;
        $sexe  = $this->chance(0.5) ? 'M' : 'F';

        // 15 % de fratries : même parent qu'un élève déjà inscrit
        if ($this->parents && $this->chance(0.15)) {
            [$parentId, $nom] = $this->pick($this->parents);
        } else {
            $nom = $this->pick(self::NOMS);
            $this->seqParent++;
            $parentId = $this->user('parent', "parent{$this->seqParent}@{$slug}.demo",
                $this->pick(self::PRENOMS_M) . ' ' . $nom, '9' . $this->rnd(1000000, 9999999));
            $this->parents[] = [$parentId, $nom];
        }

        $prenom = $this->pick($sexe === 'M' ? self::PRENOMS_M : self::PRENOMS_F);
        $this->seqEleve++;

        $id = DB::table('eleves')->insertGetId([
            'ecole_id' => $this->ecoleId,
            'matricule' => sprintf('%s%d-%04d', strtoupper(substr($slug, 0, 2)), $debut, $this->seqEleve),
            'nom' => $nom, 'prenom' => $prenom,
            'date_naissance' => Carbon::create($debut - 6 - $ni, $this->rnd(1, 12), $this->rnd(1, 28))->toDateString(),
            'sexe' => $sexe, 'ville_origine' => $this->pickPondere($this->cfg['villes']),
            'annee_entree' => self::ANNEES[$yi], 'statut' => 'actif',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);

        DB::table('parent_eleve')->insert([
            'parent_id' => $parentId, 'eleve_id' => $id, 'lien' => 'pere',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);

        $r = mt_rand() / mt_getrandmax();
        $this->st[$id] = [
            'ni' => $ni, 'classe' => null, 'statut' => 'actif', 'premiere' => $yi,
            'prenom' => $prenom, 'nom' => $nom, 'parent' => $parentId,
            'ability' => $this->clip($this->normal(12.5, 2.8), 6, 18),
            'decline' => $this->chance(0.10),
            'pay' => $r < 0.70 ? 'bon' : ($r < 0.90 ? 'retard' : 'mauvais'),
            'off' => [], 'abs' => [], 'sumW' => 0, 'w' => 0, 'paye' => 0,
        ];

        return $id;
    }

    // =====================================================================
    //  Emploi du temps (glouton, sans conflit)
    // =====================================================================

    private function emploiDuTemps(int $yi, string $annee): void
    {
        $cours = [];
        foreach ($this->classes[$yi] as $niv => $secs) {
            foreach ($secs as $sec => $cid) {
                foreach ($this->matieres[$niv] as $nom => $mid) {
                    $partage = self::MATIERES[$nom][3] !== 'titulaire';
                    for ($h = 0; $h < self::MATIERES[$nom][1]; $h++) {
                        $cours[] = [
                            'cid' => $cid, 'mid' => $mid, 'ens' => $this->affEns[$cid][$mid],
                            'salle' => $this->salleClasse[$niv][$sec], 'prio' => $partage ? 0 : 1,
                        ];
                    }
                }
            }
        }
        // Les enseignants partagés (français, anglais) sont placés en premier
        usort($cours, fn ($a, $b) => $a['prio'] <=> $b['prio']);

        $occEns = $occCls = $matJour = $charge = [];

        foreach ($cours as $c) {
            $jours = range(1, 6);
            usort($jours, fn ($a, $b) => ($charge[$c['cid']][$a] ?? 0) <=> ($charge[$c['cid']][$b] ?? 0) ?: $a <=> $b);

            foreach ($jours as $j) {
                if (($matJour[$c['cid']][$j][$c['mid']] ?? 0) >= 2) {
                    continue;
                }
                foreach (self::SLOTS as $s => [$hd, $hf]) {
                    if (isset($occCls[$c['cid']][$j][$s]) || isset($occEns[$c['ens']][$j][$s])) {
                        continue;
                    }
                    $occCls[$c['cid']][$j][$s] = $occEns[$c['ens']][$j][$s] = true;
                    $matJour[$c['cid']][$j][$c['mid']] = ($matJour[$c['cid']][$j][$c['mid']] ?? 0) + 1;
                    $charge[$c['cid']][$j] = ($charge[$c['cid']][$j] ?? 0) + 1;

                    $this->creneauxIdx[$c['cid']][$j][] = DB::table('creneaux')->insertGetId([
                        'ecole_id' => $this->ecoleId, 'classe_id' => $c['cid'], 'matiere_id' => $c['mid'],
                        'enseignant_id' => $c['ens'], 'salle_id' => $c['salle'], 'jour' => $j,
                        'heure_debut' => $hd, 'heure_fin' => $hf, 'annee_scolaire' => $annee,
                        'created_at' => $this->now, 'updated_at' => $this->now,
                    ]);
                    continue 3; // cours placé
                }
            }
        }
    }

    // =====================================================================
    //  Absences, notes, paiements
    // =====================================================================

    private function absencesEleve(int $id, int $cid, int $yi, string $annee, bool $courante, float $fraction): void
    {
        $e = $this->st[$id];
        $lambda = (max(0.5, 2 + (12 - $e['ability']) * 0.8) + ($e['decline'] ? 6 : 0)) * $fraction;
        $n = $this->poisson($lambda);

        $rows = [];
        $nbAbs = 0;
        $motifs = ['Maladie', 'Rendez-vous médical', 'Raison familiale', 'Certificat médical', 'Déplacement familial'];

        for ($i = 0; $i < $n; $i++) {
            $date = $this->jourScolaire($yi, $courante);
            $retard = $this->chance(0.25);
            $justifiee = $this->chance($retard ? 0.2 : ($e['decline'] ? 0.3 : 0.6));
            $nbAbs += $retard ? 0 : 1;

            $creneauId = null;
            if ($courante) {
                $ids = $this->creneauxIdx[$cid][$date->dayOfWeekIso] ?? [];
                $creneauId = $ids ? $this->pick($ids) : null;
            }

            $rows[] = [
                'ecole_id' => $this->ecoleId, 'eleve_id' => $id, 'creneau_id' => $creneauId,
                'date_abs' => $date->toDateString(), 'type' => $retard ? 'retard' : 'absence',
                'justifiee' => $justifiee, 'motif' => $justifiee ? $this->pick($motifs) : null,
                'annee_scolaire' => $annee, 'created_at' => $this->now, 'updated_at' => $this->now,
            ];

            if ($courante) {
                $this->notification($e['parent'], $id,
                    ($retard ? 'Retard' : 'Absence') . " — {$e['prenom']} {$e['nom']}",
                    "Bonjour,\n\nNous vous informons que {$e['prenom']} {$e['nom']} a été noté(e) avec "
                    . ($retard ? 'un retard' : 'une absence') . ' le ' . $date->format('d/m/Y') . ".\n\n"
                    . "Vous pouvez justifier cette absence depuis votre espace parent (menu Absences).\n\nCordialement,\nL'équipe pédagogique",
                    $this->titulaireUser($cid), $date->copy()->setTime(12, $this->rnd(0, 59)));
            }
        }

        $this->bulk('absences', $rows);
        $this->st[$id]['abs'][$yi] = $nbAbs;
    }

    private function notesClasse(int $cid, string $niv, array $eleves, int $yi, string $annee, bool $courante): void
    {
        $debut = 2024 + $yi;
        $notes = [];

        foreach ($this->matieres[$niv] as $nom => $mid) {
            $coef = self::MATIERES[$nom][0];

            foreach (self::EVALS as $t => $evals) {
                foreach ($evals as [$type, $titre, $mois, $jour]) {
                    $date = Carbon::create($mois >= 9 ? $debut : $debut + 1, $mois, $jour);
                    if ($courante && $date->gt($this->today)) {
                        continue;
                    }

                    $evalId = DB::table('evaluations')->insertGetId([
                        'ecole_id' => $this->ecoleId, 'classe_id' => $cid, 'matiere_id' => $mid,
                        'enseignant_id' => $this->affEns[$cid][$mid], 'titre' => $titre, 'trimestre' => $t,
                        'type' => $type, 'date_eval' => $date->toDateString(), 'bareme' => 20,
                        'annee_scolaire' => $annee, 'created_at' => $this->now, 'updated_at' => $this->now,
                    ]);

                    foreach ($eleves as $id) {
                        $e = &$this->st[$id];
                        $e['off'][$mid] ??= $this->normal(0, 1.5);

                        $v = $e['ability'] + $e['off'][$mid]
                            - 0.12 * ($e['abs'][$yi] ?? 0)
                            - ($e['decline'] ? 0.9 * ($t - 1) + ($courante ? 3 : 0) : 0)
                            - ($type === 'examen' ? 0.5 : 0)
                            + $this->normal(0, 1.8);
                        $v = round($this->clip($v, 0, 20) * 4) / 4;

                        $e['sumW'] += $v * $coef;
                        $e['w'] += $coef;
                        unset($e);

                        $notes[] = [
                            'evaluation_id' => $evalId, 'eleve_id' => $id, 'valeur' => $v,
                            'created_at' => $this->now, 'updated_at' => $this->now,
                        ];
                    }
                }
            }
        }

        $this->bulk('notes', $notes);
    }

    private function paiementsEleve(int $id, array $fraisNiveau, int $yi, string $annee, bool $courante): void
    {
        $e = $this->st[$id];
        $debut = 2024 + $yi;
        $finAnnee = Carbon::create($debut + 1, 7, 31);
        $du = array_sum(array_column($fraisNiveau, 'montant'));
        $paye = 0;
        $rows = [];
        $modes = ['especes' => 50, 'virement' => 20, 'cheque' => 15, 'mobile' => 15];

        foreach ($fraisNiveau as $k => $f) {
            if ($e['pay'] === 'mauvais' && ($k === 3 || ($k === 2 && $this->chance(0.6)))) {
                continue; // impayé
            }

            /** @var Carbon $ech */
            $ech = $f['echeance'];
            $date = match ($e['pay']) {
                'bon'     => $ech->copy()->subDays($this->rnd(0, 12)),
                'retard'  => $ech->copy()->addDays($this->rnd(10, 60)),
                'mauvais' => $ech->copy()->addDays($this->rnd(20, 90)),
            };
            if ($k === 0) { // inscription : début septembre
                $date = Carbon::create($debut, 9, $this->rnd(1, 12))->addDays($e['pay'] === 'bon' ? 0 : $this->rnd(5, 30));
            }

            // Paiement en deux fois pour certaines familles en retard
            $parts = ($e['pay'] === 'retard' && $k > 0 && $this->chance(0.3))
                ? [[$f['montant'] / 2, $date], [$f['montant'] / 2, $date->copy()->addDays($this->rnd(15, 30))]]
                : [[$f['montant'], $date]];

            foreach ($parts as [$montant, $d]) {
                if ($d->gt($this->today) || $d->gt($finAnnee)) {
                    continue;
                }
                $mode = $this->pickPondere($modes);
                $paye += $montant;
                $rows[] = [
                    'ecole_id' => $this->ecoleId, 'eleve_id' => $id, 'frais_id' => $f['id'], 'montant' => $montant,
                    'date_paiement' => $d->toDateString(), 'mode' => $mode,
                    'reference' => in_array($mode, ['cheque', 'virement']) ? strtoupper(substr($mode, 0, 3)) . '-' . $this->rnd(100000, 999999) : null,
                    'annee_scolaire' => $annee, 'enregistre_par' => $this->comptableId,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ];

                if ($courante) {
                    $this->notification($e['parent'], $id, 'Paiement reçu — ' . number_format($montant, 3, ',', ' ') . ' DT',
                        "Bonjour,\n\nNous confirmons la réception d'un paiement pour {$e['prenom']} {$e['nom']}.\n\n"
                        . '• Montant payé : ' . number_format($montant, 3, ',', ' ') . " DT\n"
                        . '• Date : ' . $d->format('d/m/Y') . "\n"
                        . '• Nouveau solde restant : ' . number_format(max(0, $du - $paye), 3, ',', ' ') . " DT\n\n"
                        . "Cordialement,\nLe service comptabilité",
                        $this->comptableId, $d->copy()->setTime(15, $this->rnd(0, 59)));
                }
            }
        }

        $this->bulk('paiements', $rows);
    }

    // =====================================================================
    //  Comptes de démonstration, communication, dépenses, RH
    // =====================================================================

    private function comptesDemo(): void
    {
        $slug  = $this->cfg['slug'];
        $yi    = count(self::ANNEES) - 1;
        $actifs = array_filter($this->st, fn ($e) => $e['statut'] === 'actif');

        // Enfant 1 : élève actif de 6eme A, plutôt bon élève
        $cid6A = $this->classes[$yi]['6eme']['A'];
        $candidats = array_filter($actifs, fn ($e) => $e['classe'] === $cid6A && ! $e['decline']);
        uasort($candidats, fn ($a, $b) => abs($a['ability'] - 15) <=> abs($b['ability'] - 15)); // bon élève (~15)
        $enfant1 = array_key_first($candidats) ?? array_key_first(array_filter($actifs, fn ($e) => $e['classe'] === $cid6A));

        // Le parent de l'enfant 1 devient "Parent Démo"
        $parentId = $this->st[$enfant1]['parent'];
        DB::table('users')->where('id', $parentId)->update(['email' => "parent@{$slug}.demo", 'name' => 'Parent Démo']);

        // Enfant 2 : un élève "à risque" d'une autre classe, rattaché aussi au Parent Démo
        $risque = array_filter($actifs, fn ($e) => $e['decline'] && $e['classe'] !== $cid6A);
        uasort($risque, fn ($a, $b) => abs($a['ability'] - 10.5) <=> abs($b['ability'] - 10.5)); // risque "moyen", pas le pire cas
        $enfant2 = array_key_first($risque);
        if ($enfant2) {
            DB::table('parent_eleve')->where('eleve_id', $enfant2)->delete();
            DB::table('parent_eleve')->insert([
                'parent_id' => $parentId, 'eleve_id' => $enfant2, 'lien' => 'pere',
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            $this->st[$enfant2]['parent'] = $parentId;
        }

        // Compte élève pour l'enfant 1
        $e = $this->st[$enfant1];
        $eleveUser = $this->user('eleve', "eleve@{$slug}.demo", "{$e['prenom']} {$e['nom']}");
        DB::table('eleves')->where('id', $enfant1)->update(['user_id' => $eleveUser]);
    }

    private function communicationAnneeCourante(): void
    {
        $yi = count(self::ANNEES) - 1;
        $debut = 2024 + $yi;
        $actifs = array_filter($this->st, fn ($e) => $e['statut'] === 'actif');
        $parents = array_values(array_unique(array_column($actifs, 'parent')));

        // Annonces générales (table annonces) + diffusion aux parents (messagerie)
        $annonces = [
            ['Rentrée scolaire 2026-2027', "La rentrée aura lieu le 15 septembre. Bienvenue à tous les élèves !", Carbon::create($debut, 9, 5)],
            ['Réunion parents-enseignants', "Une réunion parents-enseignants se tiendra le samedi 24 octobre à 9h.", Carbon::create($debut, 10, 12)],
            ['Vacances d\'automne', "Les vacances d'automne débutent le 1er novembre. Reprise des cours le 9 novembre.", Carbon::create($debut, 10, 28)],
        ];
        foreach ($annonces as [$titre, $contenu, $date]) {
            if ($date->gt($this->today)) {
                continue;
            }
            DB::table('annonces')->insert([
                'ecole_id' => $this->ecoleId, 'auteur_id' => $this->directeurId, 'cible_role' => 'tous',
                'titre' => $titre, 'contenu' => $contenu, 'created_at' => $date, 'updated_at' => $date,
            ]);
            $mid = $this->message($this->directeurId, null, $titre, $contenu, 'normal', 'envoye', $date);
            $rows = [];
            foreach ($parents as $p) {
                $rows[] = $this->destinataire($mid, $p, $date, 0.78);
            }
            $this->bulk('message_recipients', $rows);
        }

        // Messages enseignant -> parent
        $sujets = ['Suivi du travail en classe', 'Devoirs non rendus', 'Félicitations pour les progrès', 'Comportement en classe', 'Rendez-vous souhaité'];
        $ids = array_keys($actifs);
        for ($i = 0; $i < 30; $i++) {
            $id = $this->pick($ids);
            $e = $this->st[$id];
            $date = $this->jourScolaire($yi, true)->setTime($this->rnd(8, 17), $this->rnd(0, 59));
            $mid = $this->message($this->titulaireUser($e['classe']), $id, $this->pick($sujets),
                "Bonjour,\n\nJe souhaitais échanger avec vous au sujet de {$e['prenom']}.\n\nCordialement.", 'normal', 'envoye', $date);
            DB::table('message_recipients')->insert($this->destinataire($mid, $e['parent'], $date, 0.7));
        }

        // Réclamations parent -> direction (60 % traitées)
        $reclamations = ['Erreur sur le reçu de paiement', 'Contestation d\'une note', 'Demande de changement de classe', 'Problème de transport', 'Demande d\'attestation de scolarité'];
        for ($i = 0; $i < 12; $i++) {
            $id = $this->pick($ids);
            $date = $this->jourScolaire($yi, true)->setTime($this->rnd(8, 20), $this->rnd(0, 59));
            $mid = $this->message($this->st[$id]['parent'], $id, $this->pick($reclamations),
                "Bonjour,\n\nJe me permets de vous contacter au sujet de mon enfant. Merci de traiter ma demande.\n\nCordialement.",
                'reclamation', $this->chance(0.6) ? 'traite' : 'envoye', $date);
            DB::table('message_recipients')->insert($this->destinataire($mid, $this->directeurId, $date, 0.9));
        }
    }

    private function depenses(): void
    {
        $rows = [];
        foreach (self::ANNEES as $yi => $annee) {
            $debut = 2024 + $yi;
            $mois = Carbon::create($debut, 9, 1);
            while ($mois->lte(Carbon::create($debut + 1, 6, 1)) && $mois->lte($this->today)) {
                $inflation = 1 + 0.04 * $yi;
                foreach ([
                    'salaires'     => 15 * 1150 + 3 * 1300,
                    'fournitures'  => $this->rnd(800, 2200),
                    'maintenance'  => $this->rnd(300, 1500),
                    'energie'      => $this->rnd(600, 1300),
                ] as $cat => $montant) {
                    $rows[] = [
                        'ecole_id' => $this->ecoleId, 'categorie' => $cat, 'libelle' => ucfirst($cat) . ' ' . $mois->format('m/Y'),
                        'montant' => round($montant * $inflation, 3), 'date_depense' => $mois->copy()->addDays($this->rnd(0, 25))->toDateString(),
                        'annee_scolaire' => $annee, 'created_at' => $this->now, 'updated_at' => $this->now,
                    ];
                }
                $mois->addMonth();
            }
        }
        $this->bulk('depenses', $rows);
    }

    private function absencesEnseignants(): void
    {
        $ens = array_keys($this->ensUser);
        $motifs = ['Maladie', 'Formation', 'Congé', 'Raison familiale'];
        $rows = [];
        foreach (self::ANNEES as $yi => $annee) {
            $courante = $yi === count(self::ANNEES) - 1;
            $n = $courante ? $this->rnd(3, 6) : $this->rnd(8, 14);
            for ($i = 0; $i < $n; $i++) {
                $absent = $this->pick($ens);
                $autres = array_values(array_diff($ens, [$absent]));
                $rows[] = [
                    'ecole_id' => $this->ecoleId, 'enseignant_id' => $absent,
                    'date_abs' => $this->jourScolaire($yi, $courante)->toDateString(), 'motif' => $this->pick($motifs),
                    'remplacant_id' => $this->chance(0.7) ? $this->pick($autres) : null,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ];
            }
        }
        $this->bulk('absences_enseignants', $rows);
    }

    // =====================================================================
    //  Helpers
    // =====================================================================

    private function user(string $role, string $email, string $name, ?string $tel = null): int
    {
        return DB::table('users')->insertGetId([
            'ecole_id' => $this->ecoleId, 'name' => $name, 'email' => $email, 'telephone' => $tel,
            'role' => $role, 'actif' => true, 'password' => $this->hash,
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
    }

    private function titulaireUser(int $classeId): int
    {
        $ensId = DB::table('classes')->where('id', $classeId)->value('titulaire_id');

        return $this->ensUser[$ensId] ?? $this->directeurId;
    }

    private function message(int $sender, ?int $eleveId, string $objet, string $corps, string $categorie, string $statut, Carbon $date): int
    {
        return DB::table('messages')->insertGetId([
            'ecole_id' => $this->ecoleId, 'sender_id' => $sender, 'eleve_id' => $eleveId,
            'objet' => $objet, 'corps' => $corps, 'categorie' => $categorie, 'statut' => $statut,
            'sent_at' => $date, 'created_at' => $date, 'updated_at' => $date,
        ]);
    }

    private function destinataire(int $messageId, int $userId, Carbon $date, float $pLecture): array
    {
        $lu = $this->chance($pLecture) ? $date->copy()->addHours($this->rnd(1, 72)) : null;
        if ($lu && $lu->gt(now())) {
            $lu = null;
        }

        return ['message_id' => $messageId, 'user_id' => $userId, 'read_at' => $lu, 'created_at' => $date, 'updated_at' => $date];
    }

    /** Message automatique (catégorie "systeme") */
    private function notification(int $parentId, int $eleveId, string $objet, string $corps, int $sender, Carbon $date): void
    {
        $mid = $this->message($sender, $eleveId, $objet, $corps, 'systeme', 'envoye', $date);
        DB::table('message_recipients')->insert($this->destinataire($mid, $parentId, $date, 0.7));
    }

    /** Jour d'école aléatoire (lundi → samedi) dans l'année scolaire, jamais dans le futur */
    private function jourScolaire(int $yi, bool $courante): Carbon
    {
        $debut = Carbon::create(2024 + $yi, 9, 16);
        $fin = $courante ? $this->today->copy() : Carbon::create(2025 + $yi, 6, 20);
        if ($fin->lt($debut)) {
            $fin = $debut->copy();
        }
        $d = $debut->copy()->addDays($this->rnd(0, max(0, (int) abs($debut->diffInDays($fin)))));
        if ($d->dayOfWeekIso === 7) {
            $d->subDay(); // dimanche -> samedi
        }

        return $d;
    }

    private function bulk(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function rnd(int $a, int $b): int
    {
        return mt_rand($a, $b);
    }

    private function chance(float $p): bool
    {
        return mt_rand() / mt_getrandmax() < $p;
    }

    private function pick(array $items): mixed
    {
        return $items[array_rand($items)];
    }

    private function pickPondere(array $poids): string
    {
        $r = mt_rand(1, array_sum($poids));
        foreach ($poids as $valeur => $p) {
            if (($r -= $p) <= 0) {
                return $valeur;
            }
        }

        return array_key_first($poids);
    }

    private function normal(float $moyenne, float $ecart): float
    {
        $u1 = max(mt_rand() / mt_getrandmax(), 1e-9);
        $u2 = mt_rand() / mt_getrandmax();

        return $moyenne + $ecart * sqrt(-2 * log($u1)) * cos(2 * M_PI * $u2);
    }

    private function poisson(float $lambda): int
    {
        $l = exp(-$lambda);
        $k = 0;
        $p = 1;
        do {
            $k++;
            $p *= mt_rand() / mt_getrandmax();
        } while ($p > $l && $k < 200);

        return $k - 1;
    }

    private function clip(float $v, float $min, float $max): float
    {
        return max($min, min($max, $v));
    }
}
