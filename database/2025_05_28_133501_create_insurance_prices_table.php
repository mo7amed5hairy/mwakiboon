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
        Schema::create('insurance_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->onDelete('cascade');
            $table->foreignId('company_id')->constrained('insurance_companies')->onDelete('cascade');
            $table->enum('item_type', ['medicine', 'procedure', 'test', 'medical_supplies']);
            $table->unsignedBigInteger('item_id');
            $table->decimal('special_price', 10, 2);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'company_id', 'item_type', 'item_id'], 'insurance_price_unique');
        });
    }



    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('insurance_prices');
    }
};
