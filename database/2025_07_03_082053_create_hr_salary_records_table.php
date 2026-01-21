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
        Schema::create('hr_salary_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id') // رقم الموظف
                ->constrained('employees')
                ->onDelete('cascade');

            $table->foreignId('clinic_id') // رقم العيادة
                ->constrained('clinics')
                ->onDelete('cascade');


            $table->enum('transaction_type', ['payment', 'deduction', 'bonus']) // نوع المعاملة [صرف، خصم، مكافأة]
                ;

            $table->string('record_month'); //  

            $table->decimal('amount', 10, 2); // قيمة المعاملة
            $table->text('notes')->nullable(); // ملاحظات

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hr_salary_records');
    }
};
