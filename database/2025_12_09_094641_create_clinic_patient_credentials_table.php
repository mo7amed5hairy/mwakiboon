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
        Schema::create('clinic_patient_credentials', function (Blueprint $table) {
            $table->id();
    
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('credential_id');
    
            // Unique لكل مريض داخل نفس العيادة
            $table->unique(['clinic_id', 'patient_id']);
    
            $table->foreign('clinic_id')
                  ->references('id')->on('clinics')
                  ->onDelete('cascade');
    
            $table->foreign('patient_id')
                  ->references('id')->on('patients')
                  ->onDelete('cascade');
    
            $table->foreign('credential_id')
                  ->references('id')->on('patient_credentials')
                  ->onDelete('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('clinic_patient_credentials');
    }

};
