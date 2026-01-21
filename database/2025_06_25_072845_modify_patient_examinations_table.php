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
        Schema::table('patient_examinations', function (Blueprint $table) {
            // أولاً: حذف الـ foreign key إن وجد (لو معمول على patient_id أو clinic_id)
            $table->dropForeign(['patient_id']);
            $table->dropForeign(['clinic_id']);

            // ثانياً: حذف الـ unique index
            $table->dropUnique('patient_examinations_patient_id_clinic_id_unique');
        });
    }

    public function down()
    {
        Schema::table('patient_examinations', function (Blueprint $table) {
            // إعادة الـ unique index
            $table->unique(['patient_id', 'clinic_id']);

            // لو حبيت ترجع الـ foreign key تاني (لو كانوا موجودين)
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('clinic_id')->references('id')->on('clinics')->onDelete('cascade');
        });
    }
};
