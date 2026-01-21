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
        Schema::create('child_examinations', function (Blueprint $table) {
            $table->id();
            $table->text('note')->nullable();
            $table->string('delivery')->nullable();
            $table->string('cdd')->nullable();
            $table->text('cdd_desc')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('child_examinations');
    }
};
