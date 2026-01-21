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
        Schema::create('child_examination_medications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_examination_id')->constrained('child_examinations')->onDelete('cascade');
            $table->foreignId('medication_id')->constrained('medications')->onDelete('restrict');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('child_examination_medications');
    }
};
