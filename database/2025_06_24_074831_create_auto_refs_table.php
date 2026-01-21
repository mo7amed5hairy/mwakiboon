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
        Schema::create('auto_refs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eye_prescription_id')->constrained('eye_prescriptions')->onDelete('cascade');
            $table->enum('eye', ['od', 'os']);
            $table->string('value')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('auto_refs');
    }
};
