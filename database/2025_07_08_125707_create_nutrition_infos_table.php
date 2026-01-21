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
        Schema::create('nutrition_info', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');
            $table->foreignId('currentDietType')->nullable()->constrained('diet_types')->onDelete('set null');

            $table->json('foodPreferences')->nullable();
            $table->json('foodDislikes')->nullable();
            $table->string('mealTiming')->nullable();
            $table->string('eatingOutFrequency')->nullable();
            $table->string('cookingSkills')->nullable();
            $table->json('supplements')->nullable();
            $table->json('previousDiets')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nutrition_infos');
    }
};
