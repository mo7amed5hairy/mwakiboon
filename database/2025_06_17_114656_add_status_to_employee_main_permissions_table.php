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
        Schema::table('employee_main_permissions', function (Blueprint $table) {
            $table->enum('status', ['0', '1'])->nullable()->after('clinic_id'); // غيّر "name" حسب آخر عمود عندك
        });
    }

    public function down(): void
    {
        Schema::table('employee_main_permissions', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
