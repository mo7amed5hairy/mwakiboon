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
        Schema::table('insurance_claims', function (Blueprint $table) {
            $table->foreignId('patient_invoice_id')
                 ->nullable()
                ->constrained('patients_invoices')
                ->onDelete('cascade')
                ->after('clinic_id');
        });
    }

    public function down()
    {
        Schema::table('insurance_claims', function (Blueprint $table) {
            $table->dropForeign(['patient_invoice_id']);
            $table->dropColumn('patient_invoice_id');
        });
    }
};
