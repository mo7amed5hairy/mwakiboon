<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEmployeeSubPermissionsTable extends Migration
{
    public function up()
    {
        Schema::create('employee_sub_permissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sub_permission_id')->constrained('sub_permissions')->onDelete('cascade');
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('clinic_id')->constrained('clinics')->onDelete('cascade');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down()
    {
        Schema::dropIfExists('employee_sub_permissions');
    }
}
