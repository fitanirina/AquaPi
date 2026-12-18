<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCommercialWorkflowTables extends Migration
{
    public function up()
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->string('nom', 150);
            $table->string('email', 180)->nullable();
            $table->string('telephone', 40)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->index(['exploitation_id', 'actif', 'nom'], 'clients_tenant_active_name_index');
        });

        Schema::create('commandes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->string('reference', 40);
            $table->date('date_commande');
            $table->string('statut', 24)->default('brouillon');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('restrict');
            $table->foreign('utilisateur_id')->references('id')->on('users')->onDelete('set null');
            $table->unique(['exploitation_id', 'reference'], 'commandes_tenant_reference_unique');
            $table->index(['exploitation_id', 'statut', 'date_commande'], 'commandes_tenant_status_date_index');
        });

        Schema::create('lignes_commande', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('commande_id');
            $table->string('description', 180);
            $table->decimal('quantite_kg', 12, 3);
            $table->decimal('prix_unitaire_mga', 14, 2);
            $table->decimal('total_mga', 16, 2);
            $table->timestamps();
            $table->foreign('commande_id')->references('id')->on('commandes')->onDelete('cascade');
            $table->index('commande_id');
        });

        Schema::create('factures', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->unsignedBigInteger('commande_id')->unique();
            $table->string('numero', 60);
            $table->date('date_emission');
            $table->date('date_echeance');
            $table->decimal('total_mga', 16, 2);
            $table->string('statut', 24)->default('emise');
            $table->timestamps();
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->foreign('commande_id')->references('id')->on('commandes')->onDelete('restrict');
            $table->unique(['exploitation_id', 'numero'], 'factures_tenant_number_unique');
            $table->index(['exploitation_id', 'statut', 'date_echeance'], 'factures_tenant_status_due_index');
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('facture_id');
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->decimal('montant_mga', 16, 2);
            $table->string('mode', 30);
            $table->string('reference', 100)->nullable();
            $table->dateTime('date_paiement');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('facture_id')->references('id')->on('factures')->onDelete('restrict');
            $table->foreign('utilisateur_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['facture_id', 'date_paiement'], 'paiements_invoice_date_index');
        });

        Schema::create('livraisons', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('commande_id')->unique();
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->string('statut', 24)->default('preparation');
            $table->string('transporteur', 120)->nullable();
            $table->string('reference_suivi', 120)->nullable();
            $table->dateTime('date_expedition')->nullable();
            $table->date('date_livraison_prevue')->nullable();
            $table->dateTime('date_livraison_reelle')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('commande_id')->references('id')->on('commandes')->onDelete('restrict');
            $table->foreign('utilisateur_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['statut', 'date_livraison_prevue'], 'livraisons_status_eta_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('livraisons');
        Schema::dropIfExists('paiements');
        Schema::dropIfExists('factures');
        Schema::dropIfExists('lignes_commande');
        Schema::dropIfExists('commandes');
        Schema::dropIfExists('clients');
    }
}
