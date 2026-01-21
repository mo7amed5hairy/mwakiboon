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
        Schema::create('supplier_invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('supplier_id');
            $table->enum('payment_method', ['Check', 'Cash']);
            $table->string('Check_no');
            $table->decimal('paid_amount', 15, 2);
            $table->decimal('remaining_amount', 15, 2);
            $table->enum('payment_status', ['partially_paid', 'totaly_paid']);
            $table->string('recipient_name');
            $table->timestamps();
            $table->softDeletes();

            // الفارعين
            $table->foreign('clinic_id')->references('id')->on('clinics')->onDelete('cascade');
            $table->foreign('invoice_id')->references('id')->on('supplier_invoices')->onDelete('cascade');
            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */   public function down()
    {
        Schema::dropIfExists('supplier_invoice_payments');
    }
};
