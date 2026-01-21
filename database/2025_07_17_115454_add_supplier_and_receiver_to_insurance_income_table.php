<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('insurance_income', function (Blueprint $table) {
            $table->string('supplier_name')->nullable()->after('payment_method');
            $table->string('receiver_name')->nullable()->after('supplier_name');
        });
    }

    public function down(): void
    {
        Schema::table('insurance_income', function (Blueprint $table) {
            $table->dropColumn('supplier_name');
            $table->dropColumn('receiver_name');
        });
    }
};
