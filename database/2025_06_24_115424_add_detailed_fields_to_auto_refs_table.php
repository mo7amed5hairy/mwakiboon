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
        Schema::table('auto_refs', function (Blueprint $table) {
            $table->string('sphere')->nullable()->after('eye');
            $table->string('cylinder')->nullable()->after('sphere');
            $table->string('axis')->nullable()->after('cylinder');
            $table->string('va')->nullable()->after('axis');
            $table->string('ph')->nullable()->after('va');
            $table->string('ou')->nullable()->after('ph');

            // لو عايز تحذف عمود value القديم
            $table->dropColumn('value');
        });
    }

    public function down()
    {
        Schema::table('auto_refs', function (Blueprint $table) {
            $table->dropColumn(['eye', 'sphere', 'cylinder', 'axis', 'va', 'ph', 'ou']);
            $table->string('value')->nullable();
        });
    }
};
