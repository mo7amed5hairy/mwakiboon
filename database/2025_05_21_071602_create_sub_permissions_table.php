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
        Schema::create('sub_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('sub_permission_name');  // اسم الصلاحية
            $table->string('description')->nullable(); // وصف اختياري
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_permissions');
    }
};


