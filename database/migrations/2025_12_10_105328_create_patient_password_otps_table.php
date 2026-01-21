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
        Schema::create('patient_password_otps', function (Blueprint $table) {
            $table->id();

            // موبايل المريض فقط
            $table->string('mobile')->index();

            // كود OTP
            $table->string('otp', 10);

            // انتهاء صلاحية الكود
            $table->timestamp('expires_at');

            // هل تم التحقق؟
            $table->boolean('is_verified')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patient_password_otps');
    }
};
