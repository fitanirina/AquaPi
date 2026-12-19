<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMouvementsStockTable extends Migration
{
    public function up()
    {
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('intrant_id');
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->unsignedBigInteger('campagne_id')->nullable();
            $table->string('type_mouvement', 20);
            $table->decimal('quantite', 12, 3);
            $table->dateTime('date_mouvement');
            $table->string('motif', 255)->nullable();
            $table->string('reference', 100)->nullable();
            $table->timestamps();
            $table->foreign('intrant_id')->references('id')->on('intrants')->onDelete('restrict');
            $table->foreign('utilisateur_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('campagne_id')->references('id')->on('campagnes')->onDelete('set null');
            $table->index(['intrant_id', 'date_mouvement']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('mouvements_stock');
    }
}
