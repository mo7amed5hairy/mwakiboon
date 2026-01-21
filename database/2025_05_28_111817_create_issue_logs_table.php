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
        Schema::create('issue_logs', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id');
            $table->string('transaction_type')->nullable();
            $table->string('product_code')->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('logged_at')->useCurrent();
            
            // Optional: لو فيه علاقة مع جدول المنتجات
            // $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('issue_logs');
    }
};
