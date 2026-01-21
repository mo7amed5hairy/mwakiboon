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
        Schema::create('eye_vascs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eye_prescription_id')->constrained()->onDelete('cascade');
            $table->enum('eye', ['od', 'os']); // العين
            $table->string('value')->nullable(); // القيمة
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eye_vascs');
    }
};


