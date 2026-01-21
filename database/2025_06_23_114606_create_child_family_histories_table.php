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
        Schema::create('child_family_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_examination_id')->constrained()->onDelete('cascade');
            $table->string('chronic_disease')->nullable();
            $table->text('chronic_disease_desc')->nullable();
            $table->string('allergies')->nullable();
            $table->text('allergies_desc')->nullable();
            $table->string('genetic_diseases')->nullable();
            $table->text('genetic_diseases_desc')->nullable();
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
        Schema::dropIfExists('child_family_histories');
    }
};
