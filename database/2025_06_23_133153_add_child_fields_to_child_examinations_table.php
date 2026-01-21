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
        Schema::table('child_examinations', function (Blueprint $table) {
            $table->foreignId('ChilderComplaintMapping')->nullable()->constrained('complaints')->onDelete('restrict');
            $table->foreignId('Allergy')->nullable()->constrained('medication_doses')->onDelete('restrict');
            $table->foreignId('MedicationsTaken')->nullable()->constrained('medications')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('child_examinations', function (Blueprint $table) {
            $table->dropForeign(['ChilderComplaintMapping']);
            $table->dropColumn('ChilderComplaintMapping');

            $table->dropForeign(['Allergy']);
            $table->dropColumn('Allergy');

            $table->dropForeign(['MedicationsTaken']);
            $table->dropColumn('MedicationsTaken');
        });
    }
};
