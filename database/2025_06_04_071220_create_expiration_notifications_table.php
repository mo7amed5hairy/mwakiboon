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
    Schema::create('expiration_notifications', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('clinic_id');
        $table->string('product_code');
        $table->date('expiration_date');
        $table->enum('store_type', ['main', 'sub']);
        $table->timestamp('read_at')->nullable();
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expiration_notifications');
    }
};
