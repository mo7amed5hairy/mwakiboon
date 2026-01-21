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
        Schema::table('patients_invoices', function (Blueprint $table) {
            // تأكد إن العمود موجود أولاً
            $table->unsignedBigInteger('patient_id')->change();

            // أضف الـ foreign key
            $table->foreign('patient_id')
                  ->references('id')
                  ->on('patients')
                  ->onDelete('cascade'); // تقدر تغيرها لـ restrict أو set null لو حابب
        });
    }

    public function down()
    {
        Schema::table('patients_invoices', function (Blueprint $table) {
            $table->dropForeign(['patient_id']);
        });
    }
};
