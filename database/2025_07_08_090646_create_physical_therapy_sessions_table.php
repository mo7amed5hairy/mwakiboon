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
        Schema::create('physical_therapy_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');

            $table->foreignId('patient_booking_id')
                ->nullable()
                ->constrained('patient_bookings')
                ->onDelete('cascade');

            $table->foreignId('plan_id')->constrained('physical_therapy_plans')->onDelete('cascade');
            $table->date('session_date');
            $table->enum('status', ['pending', 'scheduled', 'complete'])->default('pending');
            $table->timestamps();
        });
    }



    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('physical_therapy_sessions');
    }
};
