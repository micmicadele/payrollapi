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
        Schema::connection('sqlsrv')->create('tbl_additional_payroll', function (Blueprint $table) {
            $table->id();
            $table->string('EmpID');
            $table->string('remarks');
            $table->integer('cutoff'); // 1 first then 2 second
            $table->string('pyear');
            $table->string('pmonth');
            $table->float('amount_to_add')->default(0);
            $table->integer('posted')->default(0); // 0 not posted, 1 posted , 2 cancelled
            $table->string('last_edited_by');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlsrv')->dropIfExists('tbl_additional_payroll');
    }
};
