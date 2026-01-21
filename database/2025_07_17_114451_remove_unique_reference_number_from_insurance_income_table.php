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
        Schema::table('insurance_income', function (Blueprint $table) {
            $table->dropUnique('insurance_income_reference_number_unique'); // أو use index name حسب اسم المفتاح في قاعدة البيانات
        });
    }

    public function down()
    {
        Schema::table('insurance_income', function (Blueprint $table) {
            $table->unique('reference_number');
        });
    }
};
