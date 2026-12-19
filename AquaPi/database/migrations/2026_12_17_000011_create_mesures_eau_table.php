<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMesuresEauTable extends Migration
{
    public function up()
    {
        Schema::create('mesures_eau', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('capteur_id');
            $table->dateTime('date_mesure');
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('ph', 4, 2)->nullable();
            $table->decimal('oxygene_dissous', 6, 2)->nullable();
            $table->decimal('transparence_cm', 6, 2)->nullable();
            $table->json('donnees_brutes')->nullable();
            $table->timestamps();
            $table->foreign('capteur_id')->references('id')->on('capteurs')->onDelete('restrict');
            $table->index(['capteur_id', 'date_mesure'], 'mesures_capteur_date_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('mesures_eau');
    }
}
