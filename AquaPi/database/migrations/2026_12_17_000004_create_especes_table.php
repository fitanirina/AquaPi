<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEspecesTable extends Migration
{
    public function up()
    {
        Schema::create('especes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('nom', 120)->unique();
            $table->string('nom_scientifique', 150)->nullable()->unique();
            $table->text('description')->nullable();
            $table->decimal('temperature_min', 5, 2)->nullable();
            $table->decimal('temperature_max', 5, 2)->nullable();
            $table->decimal('ph_min', 4, 2)->nullable();
            $table->decimal('ph_max', 4, 2)->nullable();
            $table->decimal('oxygene_min', 5, 2)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('especes');
    }
}
