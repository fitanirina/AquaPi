<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSensorHmacCredentials extends Migration
{
    public function up()
    {
        Schema::table('capteurs', function (Blueprint $table) {
            $table->text('api_secret_encrypted')->nullable()->after('statut');
            $table->dateTime('api_secret_created_at')->nullable()->after('api_secret_encrypted');
            $table->dateTime('api_secret_revoked_at')->nullable()->after('api_secret_created_at');
        });
    }

    public function down()
    {
        Schema::table('capteurs', function (Blueprint $table) {
            $table->dropColumn(['api_secret_encrypted', 'api_secret_created_at', 'api_secret_revoked_at']);
        });
    }
}
