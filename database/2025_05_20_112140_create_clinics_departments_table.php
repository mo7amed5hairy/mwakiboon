<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinics_departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('main_department_id')->constrained('main_departments')->onDelete('cascade');
            $table->string('clinic_department_name');
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinics_departments');
    }
};
