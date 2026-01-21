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
        Schema::create('doctor_commitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('doctor_id');
            $table->unsignedBigInteger('patient_id');
            $table->string('type'); // example: procedure
            $table->string('item_name');
            $table->decimal('price', 10, 2); // السعر الكلي للإجراء
            $table->decimal('commition_amount', 10, 2); // قيمة العمولة المحسوبة
            $table->decimal('employee_commition', 10, 2); // عمولة الموظف الأصلية
            $table->timestamps();

            $table->foreign('doctor_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('doctor_commitions');
    }
};
