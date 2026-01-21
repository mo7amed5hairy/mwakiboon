<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStatusToPatientsInvoicesTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('patients_invoices', function (Blueprint $table) {
            $table->enum('status', ['opened', 'closed'])->default('opened')->after('id'); // تقدر تغير after لو حابب مكان تاني
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patients_invoices', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
}
