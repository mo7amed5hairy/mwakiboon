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
        Schema::create('patient_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_invoice_id')->constrained('patients_invoices')->onDelete('cascade');
            $table->string('item_id');
            $table->integer('source_id');
            $table->enum('item_type', ['medicine', 'procedure', 'test', 'medical_supplies','package']);
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::dropIfExists('patient_invoice_items');
    }
};
