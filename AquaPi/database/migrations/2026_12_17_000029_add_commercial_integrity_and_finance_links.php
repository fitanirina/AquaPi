<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCommercialIntegrityAndFinanceLinks extends Migration
{
    public function up()
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->string('idempotency_key', 36)->nullable();
            $table->unique(['exploitation_id', 'idempotency_key'], 'commandes_tenant_idempotency_unique');
        });

        Schema::table('lignes_commande', function (Blueprint $table) {
            $table->unsignedBigInteger('recolte_id')->nullable();
            $table->index('recolte_id', 'lignes_commande_recolte_index');
        });

        Schema::table('paiements', function (Blueprint $table) {
            $table->string('idempotency_key', 36)->nullable();
            $table->unique(['facture_id', 'idempotency_key'], 'paiements_invoice_idempotency_unique');
        });

        Schema::table('operations_financieres', function (Blueprint $table) {
            $table->unsignedBigInteger('paiement_id')->nullable();
            $table->unsignedBigInteger('facture_id')->nullable();
            $table->unique('paiement_id', 'operations_paiement_unique');
            $table->index('facture_id', 'operations_facture_index');
        });
    }

    public function down()
    {
        Schema::table('operations_financieres', function (Blueprint $table) {
            $table->dropIndex('operations_facture_index');
            $table->dropUnique('operations_paiement_unique');
            $table->dropColumn(['facture_id', 'paiement_id']);
        });
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropUnique('paiements_invoice_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
        Schema::table('lignes_commande', function (Blueprint $table) {
            $table->dropIndex('lignes_commande_recolte_index');
            $table->dropColumn('recolte_id');
        });
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropUnique('commandes_tenant_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
}
