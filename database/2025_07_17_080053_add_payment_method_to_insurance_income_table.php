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
        Schema::table('insurance_income', function (Blueprint $table) {
            // تأكد أن جدول payment_methods موجود وفيه عمود id
            $table->unsignedBigInteger('payment_method')->nullable()->after('id');

            $table->foreign('payment_method')
                ->references('id')
                ->on('payment_methods')
                ->onDelete('set null'); // أو ممكن تخليها cascade لو بتحب
        });
    }

    public function down()
    {
        Schema::table('insurance_income', function (Blueprint $table) {
            $table->dropForeign(['payment_method']);
            $table->dropColumn('payment_method');
        });
    }
};
