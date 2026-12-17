<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOperationsFinancieresTable extends Migration
{
    public function up()
    {
        Schema::create('operations_financieres', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->unsignedBigInteger('campagne_id')->nullable();
            $table->unsignedBigInteger('utilisateur_id')->nullable();
            $table->string('type_operation', 20);
            $table->string('categorie', 60);
            $table->string('libelle', 180);
            $table->decimal('montant', 14, 2);
            $table->date('date_operation');
            $table->string('reference', 100)->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->foreign('campagne_id')->references('id')->on('campagnes')->onDelete('set null');
            $table->foreign('utilisateur_id')->references('id')->on('users')->onDelete('set null');
            $table->index(['exploitation_id', 'type_operation', 'date_operation'], 'operations_scope_type_date_index');
            $table->index('campagne_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('operations_financieres');
    }
}
