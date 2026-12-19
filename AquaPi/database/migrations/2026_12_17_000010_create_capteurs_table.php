<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCapteursTable extends Migration
{
    public function up()
    {
        Schema::create('capteurs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('bassin_id');
            $table->string('identifiant', 120)->unique();
            $table->string('type_capteur', 30);
            $table->string('mode', 20)->default('simulation');
            $table->dateTime('date_derniere_communication')->nullable();
            $table->string('statut', 20)->default('actif');
            $table->timestamps();
            $table->foreign('bassin_id')->references('id')->on('bassins')->onDelete('restrict');
            $table->index(['bassin_id', 'statut']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('capteurs');
    }
}
