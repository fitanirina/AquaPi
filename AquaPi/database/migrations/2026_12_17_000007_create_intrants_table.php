<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIntrantsTable extends Migration
{
    public function up()
    {
        Schema::create('intrants', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->string('nom', 120);
            $table->string('categorie', 50);
            $table->string('unite', 20);
            $table->decimal('quantite_stock', 12, 3)->default(0);
            $table->decimal('stock_minimum', 12, 3)->default(0);
            $table->decimal('prix_unitaire', 12, 2)->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->unique(['exploitation_id', 'nom', 'categorie'], 'intrants_scope_nom_category_unique');
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->index(['exploitation_id', 'actif']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('intrants');
    }
}
