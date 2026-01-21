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
        Schema::create('lifestyles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');
            $table->enum('activityLevel', ['sedentary', 'light', 'moderate', 'active', 'very-active']);
            $table->string('exerciseFrequency')->nullable();
            $table->foreignId('exerciseTypes')->nullable()->constrained('exercise_types')->onDelete('set null');
            $table->float('sleepHours')->nullable();
            $table->enum('sleepQuality', ['poor', 'fair', 'good', 'excellent'])->nullable();
            $table->enum('stressLevel', ['low', 'moderate', 'high', 'very-high'])->nullable();
            $table->enum('smokingStatus', ['never', 'former', 'current'])->nullable();
            $table->enum('alcoholConsumption', ['none', 'occasional', 'moderate', 'heavy'])->nullable();
            $table->integer('waterIntake')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lifestyles');
    }
};
