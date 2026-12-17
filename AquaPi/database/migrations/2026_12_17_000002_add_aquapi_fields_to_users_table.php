<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAquapiFieldsToUsersTable extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('exploitation_id')->nullable()->after('id');
            $table->string('first_name', 100)->nullable()->after('name');
            $table->string('role', 30)->default('technicien')->after('password');
            $table->string('status', 20)->default('active')->after('role');
            $table->foreign('exploitation_id', 'users_exploitation_id_foreign')
                ->references('id')->on('exploitations')->onDelete('restrict');
            $table->index(['exploitation_id', 'role', 'status'], 'users_scope_role_status_index');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_scope_role_status_index');
            $table->dropForeign('users_exploitation_id_foreign');
            $table->dropColumn(['exploitation_id', 'first_name', 'role', 'status']);
        });
    }
}
