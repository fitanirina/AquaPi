<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAlertTreatmentFields extends Migration
{
    public function up()
    {
        Schema::table('alertes', function (Blueprint $table) {
            $table->unsignedBigInteger('traitee_par_id')->nullable()->after('date_resolution');
            $table->text('commentaire_resolution')->nullable()->after('traitee_par_id');
            $table->foreign('traitee_par_id', 'alertes_traitee_par_id_foreign')
                ->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('alertes', function (Blueprint $table) {
            $table->dropForeign('alertes_traitee_par_id_foreign');
            $table->dropColumn(['traitee_par_id', 'commentaire_resolution']);
        });
    }
}
