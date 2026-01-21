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
            // نضيف patient_id كـ nullable بدون ربط دلوقتي
            $table->unsignedBigInteger('patient_id')->nullable()->after('invoice_no');
            $table->decimal('total_price', 10, 2)->after('patient_id');
            $table->enum('payment_method', ['cash', 'insurance'])->after('total_price');
        });

        // بعد ما تضيف العمود، ممكن تعمل الربط في خطوة مستقلة لما تتأكد من البيانات
        /*
        Schema::table('patients_invoices', function (Blueprint $table) {
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
        });
        */
    }

    public function down()
    {
        Schema::table('patients_invoices', function (Blueprint $table) {
            $table->dropColumn(['patient_id', 'total_price', 'payment_method', 'created_at', 'updated_at']);
            // في حالة لو تم تفعيل الـ foreign key مستقبلاً
            // $table->dropForeign(['patient_id']);
        });
    }
};
