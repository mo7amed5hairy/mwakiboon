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
        Schema::create('patient_prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_prescription_id')->constrained('patient_prescriptions')->onDelete('cascade');
            $table->foreignId('medicine_id')->constrained('medications')->onDelete('cascade');
            $table->foreignId('medication_dose_id')->constrained('medication_doses')->onDelete('cascade');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patient_prescription_items');
    }
};
