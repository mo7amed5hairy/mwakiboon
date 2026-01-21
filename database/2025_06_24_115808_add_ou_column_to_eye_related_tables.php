<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOuColumnToEyeRelatedTables extends Migration
{
    public function up()
    {
        $tables = [
            'old_glass_distances',
            'old_glass_nears',
            'manifest_refractions',
            'new_glasses',
            'laser_corrections',
            'eye_adds',
            'cyclos',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('ou')->nullable()->after('ph');
            });
        }
    }

    public function down()
    {
        $tables = [
            'old_glass_distances',
            'old_glass_nears',
            'manifest_refractions',
            'new_glasses',
            'laser_corrections',
            'eye_adds',
            'cyclos',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('ou');
            });
        }
    }
}
