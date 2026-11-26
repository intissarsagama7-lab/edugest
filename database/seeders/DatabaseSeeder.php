<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de démonstration : 2 écoles × 3 années scolaires.
     * Tous les comptes : mot de passe Demo@2026
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
