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
        // database/migrations/xxxx_xx_xx_create_ear_examinations_table.php
        Schema::create('ear_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_examination_id')->constrained()->onDelete('cascade');
            $table->string('normal')->nullable();
            $table->string('redness')->nullable();
            $table->string('effusion')->nullable();
            $table->string('drum_perforation')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ear_examinations');
    }
};
