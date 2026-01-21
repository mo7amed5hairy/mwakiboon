<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */    public function up()
    {
        Schema::create('sub_store_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');
            $table->foreignId('sub_store_id')->constrained('sub_stores')->onDelete('cascade');
            $table->foreignId('main_store_id')->constrained('main_store')->onDelete('cascade');
            $table->string('product_code');
            $table->integer('main_quantity');
            $table->integer('quantity');
            $table->decimal('selling_price', 10, 2);
            $table->decimal('purchase_price', 10, 2);
            $table->date('expiration_date');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('sub_store_stock');
    }
};
