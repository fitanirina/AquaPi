<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateActivitesTable extends Migration
{
    public function up()
    {
        Schema::create('activites', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->unsignedBigInteger('bassin_id');
            $table->unsignedBigInteger('campagne_id')->nullable();
            $table->unsignedBigInteger('lot_poisson_id')->nullable();
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->string('type_activite', 30);
            $table->dateTime('date_activite');
            $table->decimal('quantite_aliment_kg', 10, 3)->nullable();
            $table->unsignedInteger('nombre_poissons_mesures')->nullable();
            $table->decimal('poids_moyen_g', 10, 2)->nullable();
            $table->decimal('taille_moyenne_cm', 10, 2)->nullable();
            $table->unsignedInteger('nombre_morts')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->foreign('bassin_id')->references('id')->on('bassins')->onDelete('restrict');
            $table->foreign('campagne_id')->references('id')->on('campagnes')->onDelete('set null');
            $table->foreign('lot_poisson_id')->references('id')->on('lots_poissons')->onDelete('set null');
            $table->foreign('utilisateur_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['lot_poisson_id', 'date_activite']);
            $table->index(['exploitation_id', 'type_activite', 'date_activite'], 'activites_scope_type_date_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('activites');
    }
}
