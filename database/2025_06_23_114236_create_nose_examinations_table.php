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
        Schema::create('nose_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_examination_id')->constrained()->onDelete('cascade');
            $table->string('sneezing')->nullable();
            $table->string('itching')->nullable();
            $table->string('congestion')->nullable();
            $table->string('runny')->nullable();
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
        Schema::dropIfExists('nose_examinations');
    }
};
