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
        $table->dropUnique('patient_examinations_patient_id_clinic_id_unique');
    });
}

public function down()
{
    Schema::table('patient_examinations', function (Blueprint $table) {
        $table->unique(['patient_id', 'clinic_id']);
    });
}
};
