<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFournisseursTable extends Migration
{
    public function up()
    {
        Schema::create('fournisseurs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->string('nom', 150);
            $table->string('contact', 150)->nullable();
            $table->string('telephone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->unique(['exploitation_id', 'nom'], 'fournisseurs_exploitation_nom_unique');
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->index(['exploitation_id', 'actif']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('fournisseurs');
    }
}
