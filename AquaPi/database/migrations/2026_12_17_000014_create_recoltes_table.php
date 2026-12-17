<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRecoltesTable extends Migration
{
    public function up()
    {
        Schema::create('recoltes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('lot_poisson_id');
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->dateTime('date_recolte');
            $table->unsignedInteger('nombre_poissons');
            $table->decimal('poids_total_kg', 12, 3);
            $table->decimal('poids_moyen_g', 10, 2)->nullable();
            $table->decimal('prix_total', 14, 2)->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->foreign('lot_poisson_id')->references('id')->on('lots_poissons')->onDelete('restrict');
            $table->foreign('utilisateur_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['lot_poisson_id', 'date_recolte']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('recoltes');
    }
}
