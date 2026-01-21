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
        Schema::create('clinic_vaccinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');
            $table->string('vaccine_name');
            $table->string('scheduled_age');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'vaccine_name'], 'unique_vaccine_per_clinic');
        });
    }

    public function down()
    {
        Schema::dropIfExists('clinic_vaccinations');
    }
};



