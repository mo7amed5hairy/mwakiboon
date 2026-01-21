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
        Schema::create('patient_daily_progresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_program_id')->constrained('patient_programs')->onDelete('cascade');
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');

            $table->date('date');
            $table->json('breakfast')->nullable();
            $table->json('lunch')->nullable();
            $table->json('dinner')->nullable();
            $table->json('snacks')->nullable();
            $table->integer('water_cups')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['patient_id', 'date']); // لمنع تكرار إدخال نفس التاريخ لنفس المريض
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patient_daily_progress');
    }
};
