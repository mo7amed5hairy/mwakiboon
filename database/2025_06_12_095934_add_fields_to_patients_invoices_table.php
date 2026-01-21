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
        Schema::table('patients_invoices', function (Blueprint $table) {
            $table->decimal('tax', 10, 2)->default(0)->after('payment_method');
            $table->decimal('discount', 10, 2)->default(0)->after('tax');
            $table->decimal('paid_amount', 10, 2)->default(0)->after('discount');
            $table->decimal('after_discount', 10, 2)->default(0)->after('paid_amount');
            $table->decimal('remaining_amount', 10, 2)->default(0)->after('after_discount');
            $table->enum('payment_status', ['paid', 'unpaid'])->default('unpaid')->after('remaining_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patients_invoices', function (Blueprint $table) {
            //
        });
    }
};
