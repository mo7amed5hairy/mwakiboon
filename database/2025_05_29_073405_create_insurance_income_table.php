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
        Schema::create('insurance_income', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');
            $table->foreignId('company_id')->constrained('insurance_companies')->onDelete('cascade');
            $table->foreignId('claim_id')->constrained('insurance_claims')->onDelete('cascade');
            $table->decimal('amount_received', 15, 2);
            $table->date('received_date');
            $table->string('reference_number')->unique();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('insurance_income');
    }
};



