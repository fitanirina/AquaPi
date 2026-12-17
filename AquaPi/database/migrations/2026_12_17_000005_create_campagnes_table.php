<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCampagnesTable extends Migration
{
    public function up()
    {
        Schema::create('campagnes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('bassin_id');
            $table->unsignedBigInteger('espece_id');
            $table->string('nom', 120);
            $table->date('date_debut');
            $table->date('date_fin_prevue')->nullable();
            $table->date('date_fin_reelle')->nullable();
            $table->string('statut', 20)->default('prevue');
            $table->decimal('objectif_production_kg', 12, 2)->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->foreign('bassin_id')->references('id')->on('bassins')->onDelete('restrict');
            $table->foreign('espece_id')->references('id')->on('especes')->onDelete('restrict');
            $table->index(['bassin_id', 'statut']);
            $table->index(['espece_id', 'statut']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('campagnes');
    }
}
