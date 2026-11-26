<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de démonstration : 2 écoles × 3 années scolaires.
     * Tous les comptes : mot de passe Demo@2026
     *
     * Sécurité production : si la base contient déjà des écoles, on ne fait rien
     * (le seeder est lancé à chaque démarrage sur Render).
     */
    public function run(): void
    {
        if (DB::table('ecoles')->exists()) {
            $this->command?->info('Données déjà présentes : seeding ignoré.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
