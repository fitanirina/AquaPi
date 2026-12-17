<?php

namespace Database\Seeders;

use App\Models\Activite;
use App\Models\Alerte;
use App\Models\Bassin;
use App\Models\Campagne;
use App\Models\Capteur;
use App\Models\Exploitation;
use App\Models\Intrant;
use App\Models\LotPoisson;
use App\Models\MesureEau;
use App\Models\MouvementStock;
use App\Models\OperationFinanciere;
use App\Models\Recolte;
use App\Models\SeuilQualite;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call(EspecesSeeder::class);

        $exploitation = Exploitation::firstOrCreate(
            ['nom' => 'Ferme piscicole Vakinankaratra'],
            [
                'responsable' => 'Andry Rakoto',
                'adresse' => 'Antsirabe, Madagascar',
                'telephone' => '+261 34 00 000 01',
                'email' => 'contact@aquapi.test',
                'devise' => 'MGA',
                'statut' => 'active',
            ]
        );

        $responsable = User::firstOrCreate(
            ['email' => 'responsable@aquapi.test'],
            [
                'exploitation_id' => $exploitation->id,
                'name' => 'Rakoto',
                'first_name' => 'Andry',
                'password' => Hash::make('AquapiDemo2026!'),
                'role' => 'responsable',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        if (app()->environment('local')) {
            User::firstOrCreate(
                ['email' => 'admin@aquapi.test'],
                [
                    'exploitation_id' => null,
                    'name' => 'Administrateur',
                    'first_name' => 'Plateforme',
                    'password' => Hash::make('AquapiDemo2026!'),
                    'role' => 'admin',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
        }

        $technicien = User::firstOrCreate(
            ['email' => 'technicien@aquapi.test'],
            [
                'exploitation_id' => $exploitation->id,
                'name' => 'Rabe',
                'first_name' => 'Mamy',
                'password' => Hash::make('AquapiDemo2026!'),
                'role' => 'technicien',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        $bassin = Bassin::firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Bassin A1'],
            [
                'type' => 'etang',
                'volume_m3' => 120.00,
                'capacite_max' => 1500,
                'statut' => 'occupe',
                'description' => 'Bassin de démonstration, région Vakinankaratra.',
            ]
        );

        $espece = \App\Models\Espece::where('nom', 'Tilapia du Nil')->firstOrFail();
        $campagne = Campagne::firstOrCreate(
            ['bassin_id' => $bassin->id, 'nom' => 'Tilapia - cycle démonstration 2026'],
            [
                'espece_id' => $espece->id,
                'date_debut' => now()->subDays(45)->toDateString(),
                'date_fin_prevue' => now()->addDays(75)->toDateString(),
                'statut' => 'en_cours',
                'objectif_production_kg' => 180.00,
                'observations' => 'Campagne illustrative pour tester le suivi AquaPi.',
            ]
        );

        $lot = LotPoisson::firstOrCreate(
            ['campagne_id' => $campagne->id],
            [
                'date_empoissonnement' => now()->subDays(45)->toDateString(),
                'quantite_initiale' => 1200,
                'quantite_actuelle' => 1080,
                'poids_moyen_initial_g' => 20.00,
                'poids_moyen_actuel_g' => 110.00,
                'statut' => 'en_elevage',
                'observations' => 'Effectif restant après 20 mortalités et une récolte de 100 poissons.',
            ]
        );

        $intrant = Intrant::firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'nom' => 'Aliment croissance tilapia', 'categorie' => 'aliment'],
            [
                'unite' => 'kg',
                'quantite_stock' => 495.000,
                'stock_minimum' => 50.000,
                'prix_unitaire' => 3000.00,
                'actif' => true,
            ]
        );

        MouvementStock::firstOrCreate(
            ['intrant_id' => $intrant->id, 'reference' => 'DEMO-ENTREE-001'],
            [
                'utilisateur_id' => $responsable->id,
                'campagne_id' => $campagne->id,
                'type_mouvement' => 'entree',
                'quantite' => 500.000,
                'date_mouvement' => now()->subDays(40),
                'motif' => 'Stock initial de démonstration',
            ]
        );
        MouvementStock::firstOrCreate(
            ['intrant_id' => $intrant->id, 'reference' => 'DEMO-SORTIE-001'],
            [
                'utilisateur_id' => $technicien->id,
                'campagne_id' => $campagne->id,
                'type_mouvement' => 'sortie',
                'quantite' => 5.000,
                'date_mouvement' => now()->subDay(),
                'motif' => 'Distribution d’aliment',
            ]
        );

        Activite::firstOrCreate(
            ['lot_poisson_id' => $lot->id, 'type_activite' => 'pesee', 'date_activite' => now()->startOfMonth()->addDays(12)->setTime(8, 0)],
            [
                'exploitation_id' => $exploitation->id,
                'bassin_id' => $bassin->id,
                'campagne_id' => $campagne->id,
                'utilisateur_id' => $technicien->id,
                'nombre_poissons_mesures' => 30,
                'poids_moyen_g' => 110.00,
                'taille_moyenne_cm' => 16.50,
                'description' => 'Échantillon de 30 poissons; résultat indicatif.',
            ]
        );
        Activite::firstOrCreate(
            ['lot_poisson_id' => $lot->id, 'type_activite' => 'alimentation', 'date_activite' => now()->startOfMonth()->addDays(13)->setTime(8, 0)],
            [
                'exploitation_id' => $exploitation->id,
                'bassin_id' => $bassin->id,
                'campagne_id' => $campagne->id,
                'utilisateur_id' => $technicien->id,
                'quantite_aliment_kg' => 5.000,
                'description' => 'Distribution quotidienne de démonstration.',
            ]
        );

        Activite::firstOrCreate(
            ['lot_poisson_id' => $lot->id, 'type_activite' => 'mortalite', 'date_activite' => now()->startOfMonth()->addDays(11)->setTime(9, 0)],
            [
                'exploitation_id' => $exploitation->id,
                'bassin_id' => $bassin->id,
                'campagne_id' => $campagne->id,
                'utilisateur_id' => $technicien->id,
                'nombre_morts' => 20,
                'description' => 'Mortalité enregistrée lors du contrôle quotidien.',
            ]
        );

        $capteur = Capteur::firstOrCreate(
            ['identifiant' => 'SIM-VAK-A1-001'],
            [
                'bassin_id' => $bassin->id,
                'type_capteur' => 'multi_parametres',
                'mode' => 'simulation',
                'date_derniere_communication' => now(),
                'statut' => 'actif',
            ]
        );

        $seuil = SeuilQualite::firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'espece_id' => $espece->id],
            [
                'temperature_min' => 25.00,
                'temperature_max' => 32.00,
                'ph_min' => 6.50,
                'ph_max' => 8.50,
                'oxygene_min' => 5.00,
                'transparence_min_cm' => 20.00,
                'transparence_max_cm' => 50.00,
            ]
        );

        $mesure = MesureEau::firstOrCreate(
            ['capteur_id' => $capteur->id, 'date_mesure' => now()->startOfDay()->addHours(10)],
            [
                'temperature' => 27.10,
                'ph' => 7.20,
                'oxygene_dissous' => 4.20,
                'transparence_cm' => 32.00,
                'donnees_brutes' => ['mode' => 'simulation', 'commentaire' => 'Mesure de démonstration'],
            ]
        );

        Alerte::firstOrCreate(
            ['mesure_eau_id' => $mesure->id, 'type_alerte' => 'eau', 'parametre' => 'oxygene_dissous'],
            [
                'exploitation_id' => $exploitation->id,
                'bassin_id' => $bassin->id,
                'valeur_detectee' => 4.20,
                'seuil_reference' => $seuil->oxygene_min,
                'gravite' => 'avertissement',
                'message' => 'Oxygène dissous sous le seuil personnalisé de démonstration.',
                'statut' => 'active',
                'date_detection' => now()->subMinutes(10),
            ]
        );

        Recolte::firstOrCreate(
            ['lot_poisson_id' => $lot->id, 'date_recolte' => now()->startOfMonth()->addDays(10)->setTime(11, 0)],
            [
                'utilisateur_id' => $responsable->id,
                'nombre_poissons' => 100,
                'poids_total_kg' => 11.000,
                'poids_moyen_g' => 110.00,
                'prix_total' => 220000.00,
                'observations' => 'Récolte partielle de démonstration.',
            ]
        );

        OperationFinanciere::firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'reference' => 'DEMO-DEPENSE-001'],
            [
                'campagne_id' => $campagne->id,
                'utilisateur_id' => $responsable->id,
                'type_operation' => 'depense',
                'categorie' => 'aliment',
                'libelle' => 'Achat d’aliment pour poissons',
                'montant' => 1500000.00,
                'date_operation' => now()->subDays(40)->toDateString(),
                'observations' => 'Donnée de démonstration en MGA.',
            ]
        );
        OperationFinanciere::firstOrCreate(
            ['exploitation_id' => $exploitation->id, 'reference' => 'DEMO-RECETTE-001'],
            [
                'campagne_id' => $campagne->id,
                'utilisateur_id' => $responsable->id,
                'type_operation' => 'recette',
                'categorie' => 'vente_poissons',
                'libelle' => 'Vente issue d’une récolte partielle',
                'montant' => 220000.00,
                'date_operation' => now()->subDays(3)->toDateString(),
                'observations' => 'Donnée de démonstration en MGA.',
            ]
        );
    }
}
