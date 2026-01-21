<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */    public function up()
    {
        Schema::create('eye_vision_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('patient_id');
            
            $table->json('vision_data'); // contains od, os, notes
            
            $table->string('eom')->nullable();
            $table->string('coverUncover')->nullable();
            $table->string('tbut')->nullable();
            $table->string('diagnosis')->nullable();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('eye_vision_diagnoses');
    }
};


