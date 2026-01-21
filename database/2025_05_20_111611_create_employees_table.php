<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');
            $table->foreignId('department_id')->constrained('main_departments')->onDelete('cascade');
            $table->foreignId('specilazation_id')->constrained('main_specilizations')->onDelete('cascade');
            $table->enum('is_dr', [0, 1])->default(0); // 0 = not doctor, 1 = doctor
            $table->enum('title', ['DR', 'MR'])->nullable();
            $table->string('name');
            $table->string('job');
            $table->enum('gender', ['male', 'female']);
            $table->decimal('commision', 8, 2)->default(0);

            // الحقول الإضافية
            $table->string('address')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->decimal('salary', 10, 2)->nullable();
            $table->date('duty_start_date');
            $table->date('duty_end_date');
            $table->date('join_date')->nullable();
            $table->string('nationality')->nullable();
            $table->string('martial_status')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
