<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFournisseurToMouvementsStock extends Migration
{
    public function up()
    {
        Schema::table('mouvements_stock', function (Blueprint $table) {
            $table->unsignedBigInteger('fournisseur_id')->nullable()->after('campagne_id');
            $table->foreign('fournisseur_id')->references('id')->on('fournisseurs')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('mouvements_stock', function (Blueprint $table) {
            $table->dropForeign(['fournisseur_id']);
            $table->dropColumn('fournisseur_id');
        });
    }
}
