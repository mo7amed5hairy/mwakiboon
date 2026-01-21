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
        Schema::table('insurance_prices', function (Blueprint $table) {
            $table->dropUnique('insurance_price_unique');

            // إعادة إنشاء unique بالتركيبة الصحيحة
            $table->unique(['clinic_id', 'company_id', 'item_type', 'item_id'], 'insurance_price_unique');
        });
    }

    public function down()
    {
        Schema::table('insurance_prices', function (Blueprint $table) {
            $table->dropUnique('insurance_price_unique');
            $table->unique(['clinic_id', 'company_id', 'item_type'], 'insurance_price_unique');
        });
    }
};
