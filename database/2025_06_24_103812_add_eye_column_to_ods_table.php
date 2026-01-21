<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up()
{
    Schema::table('ods', function (Blueprint $table) {
        $table->string('eye')->nullable()->after('eye_prescription_id');
    });
}

public function down()
{
    Schema::table('ods', function (Blueprint $table) {
        $table->dropColumn('eye');
    });
}
};
