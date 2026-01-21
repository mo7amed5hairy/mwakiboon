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
        Schema::table('main_permissions', function (Blueprint $table) {
            $table->boolean('permission_value')->default(0); // أو 1 حسب ما تريده افتراضياً
        });
    }

    public function down()
    {
        Schema::table('main_permissions', function (Blueprint $table) {
            $table->dropColumn('permission_value');
        });
    }
};
