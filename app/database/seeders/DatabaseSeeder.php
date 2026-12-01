<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Données de référence uniquement. Le compte utilisateur sera créé par une commande dédiée
     * (pas d'utilisateur de test avec un mot de passe connu).
     */
    public function run(): void
    {
        $this->call(SocialPlatformSeeder::class);
    }
}
