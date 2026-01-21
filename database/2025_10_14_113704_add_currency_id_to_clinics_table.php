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
        Schema::table('clinics', function (Blueprint $table) {
            // نضيف العمود nullable
            $table->unsignedBigInteger('currency_id')->nullable()->after('email');
    
            // نضيف الـ foreign key بدون حذف أو تعديل بيانات موجودة
            $table->foreign('currency_id')
                  ->references('id')
                  ->on('currencies')
                  ->onDelete('set null'); // لو العملة اتحذفت، العمود يرجع null
        });
    }
    
    public function down()
    {
        Schema::table('clinics', function (Blueprint $table) {
            $table->dropForeign(['currency_id']);
            $table->dropColumn('currency_id');
        });
    }
};
