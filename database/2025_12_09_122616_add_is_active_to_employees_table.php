<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->enum('is_active', ['0', '1'])
                ->nullable()
                ->default('0')
                ->after('martial_status') // اختياري: تحدد مكان العمود
                ->comment('0 = غير مفعل, 1 = مفعل');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
