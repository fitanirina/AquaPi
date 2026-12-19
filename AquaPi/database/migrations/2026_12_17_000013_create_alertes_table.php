<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAlertesTable extends Migration
{
    public function up()
    {
        Schema::create('alertes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('exploitation_id');
            $table->unsignedBigInteger('mesure_eau_id')->nullable();
            $table->unsignedBigInteger('bassin_id');
            $table->string('type_alerte', 40);
            $table->string('parametre', 40)->nullable();
            $table->decimal('valeur_detectee', 12, 3)->nullable();
            $table->decimal('seuil_reference', 12, 3)->nullable();
            $table->string('gravite', 20);
            $table->text('message')->nullable();
            $table->string('statut', 20)->default('active');
            $table->dateTime('date_detection');
            $table->dateTime('date_resolution')->nullable();
            $table->timestamps();
            $table->foreign('exploitation_id')->references('id')->on('exploitations')->onDelete('restrict');
            $table->foreign('mesure_eau_id')->references('id')->on('mesures_eau')->onDelete('set null');
            $table->foreign('bassin_id')->references('id')->on('bassins')->onDelete('restrict');
            $table->index(['exploitation_id', 'statut', 'date_detection'], 'alertes_scope_status_date_index');
            $table->index(['bassin_id', 'type_alerte', 'parametre', 'statut'], 'alertes_dedup_lookup_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('alertes');
    }
}
