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
        Schema::table('patients', function (Blueprint $table) {
            // إضافة clinic_id مع علاقة foreign key
            $table->foreignId('clinic_id')->nullable()->after('patient_name')->constrained('clinics')->onDelete('cascade');

            // باقي الحقول المرتبطة بالمريض
            $table->enum('gender', ['male', 'female'])->after('clinic_id');
            $table->string('mobile')->after('gender');
            $table->date('dob')->nullable();
            $table->string('whatsapp')->nullable()->after('mobile');
            $table->integer('patient_age')->after('whatsapp');
            $table->boolean('is_whatsapp_same_as_mobile')->default(false);

            // علاقة مع الطبيب
            $table->foreignId('doctor_id')->nullable()->after('patient_age')->constrained('employees')->onDelete('cascade');

            $table->string('referred_from')->nullable()->after('doctor_id');
            $table->enum('payment_method', ['cash', 'insurance'])->after('referred_from');

            // شركات التأمين وفئة التغطية
            $table->foreignId('insurance_company_id')->nullable()->after('payment_method')->constrained('insurance_companies')->onDelete('set null');
            $table->foreignId('coverage_category_id')->nullable()->after('insurance_company_id')->constrained('coverage_categories')->onDelete('set null');

            // المستخدم اللي أضاف المريض
            $table->foreignId('added_by')->nullable()->after('coverage_category_id')->constrained('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropForeign(['clinic_id']);
            $table->dropColumn('clinic_id');

            $table->dropColumn('gender');
            $table->dropColumn('mobile');
            $table->dropColumn('whatsapp');
            $table->dropColumn('patient_age');

            $table->dropForeign(['doctor_id']);
            $table->dropColumn('doctor_id');

            $table->dropColumn('referred_from');
            $table->dropColumn('payment_method');

            $table->dropForeign(['insurance_company_id']);
            $table->dropColumn('insurance_company_id');

            $table->dropForeign(['coverage_category_id']);
            $table->dropColumn('coverage_category_id');

            $table->dropForeign(['added_by']);
            $table->dropColumn('added_by');
        });
    }
};
