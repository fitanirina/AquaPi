<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSeuilsQualiteTable extends Migration
{
    public function up()
    {
        Schema::create('seuils_qualite', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->unsignedBigInteger('espece_id');
            $table->decimal('temperature_min', 5, 2)->nullable();
            $table->decimal('temperature_max', 5, 2)->nullable();
            $table->decimal('ph_min', 4, 2)->nullable();
            $table->decimal('ph_max', 4, 2)->nullable();
            $table->decimal('oxygene_min', 6, 2)->nullable();
            $table->decimal('transparence_min_cm', 6, 2)->nullable();
            $table->decimal('transparence_max_cm', 6, 2)->nullable();
            $table->timestamps();
            $table->unique(['exploitation_id', 'espece_id'], 'seuils_exploitation_espece_unique');
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->foreign('espece_id')->references('id')->on('especes')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('seuils_qualite');
    }
}
