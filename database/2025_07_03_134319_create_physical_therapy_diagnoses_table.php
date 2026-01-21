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
        Schema::create('physical_therapy_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id');
            $table->json('physicalParts')->nullable();
            $table->string('DangerOffalling')->nullable();

            $table->string('PainLevel'); // كان unsignedBigInteger، خليه string
            $table->unsignedBigInteger('Disease')->nullable(); // كان string، خليه foreign key

            $table->unsignedBigInteger('TreatmentPlan');
            
            $table->foreign('clinic_id')->references('id')->on('clinics')->onDelete('cascade');
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('Disease')->references('id')->on('physical_therapy_entries')->onDelete('restrict');
            $table->foreign('TreatmentPlan')->references('id')->on('physical_therapy_entries')->onDelete('restrict');
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('physical_therapy_diagnoses');
    }
};
