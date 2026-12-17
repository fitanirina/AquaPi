<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLotsPoissonsTable extends Migration
{
    public function up()
    {
        Schema::create('lots_poissons', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('campagne_id')->unique();
            $table->date('date_empoissonnement');
            $table->unsignedInteger('quantite_initiale');
            $table->unsignedInteger('quantite_actuelle');
            $table->decimal('poids_moyen_initial_g', 10, 2)->nullable();
            $table->decimal('poids_moyen_actuel_g', 10, 2)->nullable();
            $table->string('statut', 20)->default('en_elevage');
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->foreign('campagne_id')->references('id')->on('campagnes')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('lots_poissons');
    }
}
