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
        Schema::create('general_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_examination_id')->constrained()->onDelete('cascade');
            $table->float('head_size')->nullable();
            $table->float('weight')->nullable();
            $table->float('height')->nullable();
            $table->float('temperature')->nullable();
            $table->float('oxygen_saturation')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('general_examinations');
    }
};
