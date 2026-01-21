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
        Schema::create('physical_therapy_plans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->onDelete('cascade');

          

            
            $table->foreignId('clinic_id')
                ->constrained('clinics')
                ->onDelete('cascade');

            $table->foreignId('diagnosis_id')
                ->constrained('physical_therapy_diagnoses')
                ->onDelete('cascade');  

            $table->foreignId('procedure_id')
                ->constrained('physical_therapy_entries')
                ->onDelete('cascade');

            $table->integer('session_count');

            $table->enum('frequency', [
                'Daily',
                'Every other day',
                'Twice a week',
                'Three times a week',
                'Once a week',
            ]);

            $table->date('start_date')->nullable();
            $table->text('notes')->nullable();

            $table->softDeletes();
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('physical_therapy_plans');
    }
};
