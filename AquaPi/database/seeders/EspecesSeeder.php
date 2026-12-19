<?php

namespace Database\Seeders;

use App\Models\Espece;
use Illuminate\Database\Seeder;

class EspecesSeeder extends Seeder
{
    /** Catalogue piscicole de référence pour les démonstrations. */
    public function run()
    {
        $especes = [
            [
                'nom' => 'Tilapia du Nil',
                'nom_scientifique' => 'Oreochromis niloticus',
                'description' => 'Espèce tropicale couramment élevée en eau douce à Madagascar.',
                'temperature_min' => 25.00,
                'temperature_max' => 32.00,
                'ph_min' => 6.50,
                'ph_max' => 8.50,
                'oxygene_min' => 5.00,
                'actif' => true,
            ],
            [
                'nom' => 'Carpe commune',
                'nom_scientifique' => 'Cyprinus carpio',
                'description' => 'Espèce d’eau douce élevée dans les étangs et bassins.',
                'temperature_min' => 18.00,
                'temperature_max' => 28.00,
                'ph_min' => 6.50,
                'ph_max' => 8.50,
                'oxygene_min' => 5.00,
                'actif' => true,
            ],
        ];

        foreach ($especes as $donnees) {
            Espece::updateOrCreate(['nom' => $donnees['nom']], $donnees);
        }
    }
}
