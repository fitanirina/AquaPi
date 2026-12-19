<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCampaignPerformanceIndexes extends Migration
{
    public function up()
    {
        Schema::table('activites', function (Blueprint $table) {
            $table->index(['campagne_id', 'type_activite', 'date_activite'], 'activites_campaign_type_date_index');
        });

        Schema::table('mouvements_stock', function (Blueprint $table) {
            $table->index(['campagne_id', 'type_mouvement'], 'mouvements_campaign_type_index');
        });
    }

    public function down()
    {
        Schema::table('mouvements_stock', function (Blueprint $table) {
            $table->dropIndex('mouvements_campaign_type_index');
        });

        Schema::table('activites', function (Blueprint $table) {
            $table->dropIndex('activites_campaign_type_date_index');
        });
    }
}
