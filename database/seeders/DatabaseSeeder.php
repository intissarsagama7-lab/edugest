<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\Ecole;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Inscription;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Step 3 : 2 écoles de démonstration × 6 comptes (un par rôle).
 * Données 100 % fictives. Mot de passe temporaire commun : Demo@2026
 * (Le gros jeu de données pour la BI sera ajouté au Step 7.)
 */
class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'Demo@2026';

    public function run(): void
    {
        $ecoles = [
            ['nom' => 'École Primaire Les Oliviers', 'ville' => 'Sousse',   'slug' => 'oliviers', 'capacite_totale' => 360],
            ['nom' => 'École Primaire El Amal',      'ville' => 'Monastir', 'slug' => 'amal',     'capacite_totale' => 300],
        ];

        foreach ($ecoles as $data) {
            $slug = $data['slug'];
            unset($data['slug']);
            $ecole = Ecole::create($data + ['annee_scolaire_courante' => '2026-2027']);

            $mk = fn (string $role, string $name) => User::create([
                'ecole_id' => $ecole->id,
                'name'     => $name,
                'email'    => "{$role}@{$slug}.demo",
                'role'     => $role,
                'password' => self::PASSWORD,
            ]);

            $mk(User::ADMIN, 'Admin Démo');
            $mk(User::DIRECTEUR, 'Directeur Démo');
            $mk(User::COMPTABLE, 'Comptable Démo');
            $uEns    = $mk(User::ENSEIGNANT, 'Enseignant Démo');
            $uParent = $mk(User::PARENT, 'Parent Démo');
            $uEleve  = $mk(User::ELEVE, 'Élève Démo');

            $ens = Enseignant::create([
                'ecole_id' => $ecole->id, 'user_id' => $uEns->id,
                'specialite' => 'Mathématiques', 'heures_max' => 24,
            ]);

            $classe = Classe::create([
                'ecole_id' => $ecole->id, 'niveau' => '6eme', 'section' => 'A',
                'capacite' => 30, 'annee_scolaire' => '2026-2027', 'titulaire_id' => $ens->id,
            ]);

            $eleve = Eleve::create([
                'ecole_id' => $ecole->id, 'user_id' => $uEleve->id, 'classe_id' => $classe->id,
                'nom' => 'Démo', 'prenom' => 'Élève', 'date_naissance' => '2015-03-12',
                'sexe' => 'M', 'ville_origine' => $ecole->ville, 'annee_entree' => '2021-2022',
            ]);

            $uParent->enfants()->attach($eleve->id, ['lien' => 'pere']);

            Inscription::create([
                'ecole_id' => $ecole->id, 'eleve_id' => $eleve->id, 'classe_id' => $classe->id,
                'annee_scolaire' => '2026-2027', 'type' => 'reinscription',
                'statut' => 'validee', 'date_inscription' => '2026-09-01',
            ]);
        }
    }
}
