<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAquaMapFieldsToBassinsTable extends Migration
{
    public function up()
    {
        Schema::table('bassins', function (Blueprint $table) {
            $table->unsignedSmallInteger('map_x')->nullable()->after('description');
            $table->unsignedSmallInteger('map_y')->nullable()->after('map_x');
            $table->unsignedSmallInteger('map_width')->default(150)->after('map_y');
            $table->unsignedSmallInteger('map_height')->default(100)->after('map_width');
            $table->smallInteger('map_rotation')->default(0)->after('map_height');
            $table->string('map_shape', 16)->default('rectangle')->after('map_rotation');
        });
    }

    public function down()
    {
        Schema::table('bassins', function (Blueprint $table) {
            $table->dropColumn(['map_x', 'map_y', 'map_width', 'map_height', 'map_rotation', 'map_shape']);
        });
    }
}
