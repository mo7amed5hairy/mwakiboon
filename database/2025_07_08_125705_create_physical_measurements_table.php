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
        Schema::create('physical_measurements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');

            $table->float('height')->nullable();
            $table->float('weight')->nullable();
            $table->float('bodyFatPercentage')->nullable();
            $table->float('muscleMass')->nullable();
            $table->float('waistCircumference')->nullable();
            $table->float('hipCircumference')->nullable();
            $table->integer('bloodPressureSystolic')->nullable();
            $table->integer('bloodPressureDiastolic')->nullable();
            $table->integer('restingHeartRate')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('physical_measurements');
    }
};
