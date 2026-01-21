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
    Schema::create('supplier_invoice_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('supplier_invoice_id')->constrained('supplier_invoices')->onDelete('cascade');
        $table->foreignId('category_id')->constrained('categories');
        $table->enum('product_status', ['Previously_Available', 'New_Product']);
        $table->string('product_name');
        $table->string('product_code')->nullable();
        $table->integer('quantity');
        $table->decimal('purchase_price', 10, 2)->nullable();
        $table->decimal('sale_price', 10, 2)->nullable();
        $table->decimal('total_purchase_price', 10, 2)->nullable();
        $table->integer('min_stock')->nullable();
        $table->date('expiration_date');
        $table->timestamps();
         $table->softDeletes();

    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_invoice_items');
    }
};


