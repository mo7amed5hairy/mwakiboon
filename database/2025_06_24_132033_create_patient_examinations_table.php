<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
    {
        Schema::create('patient_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');

            $table->text('allergy')->nullable();
            $table->text('chiefComplain')->nullable();
            $table->text('currentMedication')->nullable();
            $table->text('familyHistory')->nullable();
            $table->text('medicalHistory')->nullable();
            $table->text('ophthalmicHx')->nullable();
            $table->text('other')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['patient_id', 'clinic_id']); // منع التكرار
        });
    }

    public function down()
    {
        Schema::dropIfExists('patient_examinations');
    }
};

