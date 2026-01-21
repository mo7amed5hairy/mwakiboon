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
        Schema::create('patient_programs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');

            $table->string('title');
            $table->date('startDate');
            $table->integer('endDate'); // يفترض أنه عدد الأيام أو التاريخ بنوع int حسب التصميم الأصلي

            $table->integer('dailyWaterTarget')->nullable();

            $table->json('breakfast')->nullable();
            $table->json('lunch')->nullable();
            $table->json('dinner')->nullable();
            $table->json('snacks')->nullable();

            $table->integer('calories')->nullable();
            $table->integer('protein')->nullable();
            $table->integer('fat')->nullable();
            $table->integer('carbs')->nullable();
            $table->integer('fiber')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patient_programs');
    }
};
