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
        Schema::table('child_examinations', function (Blueprint $table) {
            $table->unsignedBigInteger('patient_id')->after('id');
            $table->unsignedBigInteger('clinic_id')->after('patient_id');

            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('clinic_id')->references('id')->on('clinics')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::table('child_examinations', function (Blueprint $table) {
            $table->dropForeign(['patient_id']);
            $table->dropForeign(['clinic_id']);
            $table->dropColumn(['patient_id', 'clinic_id']);
        });
    }
};
