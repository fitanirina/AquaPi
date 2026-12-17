<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBassinsTable extends Migration
{
    public function up()
    {
        Schema::create('bassins', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->string('nom', 100);
            $table->string('type', 50);
            $table->decimal('volume_m3', 10, 2)->nullable();
            $table->unsignedInteger('capacite_max')->nullable();
            $table->string('statut', 20)->default('disponible');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['exploitation_id', 'nom'], 'bassins_exploitation_nom_unique');
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->index(['exploitation_id', 'statut']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('bassins');
    }
}
