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
        Schema::create('tbl_custom_deductions_payroll', function (Blueprint $table) {
            $table->id();
            $table->string('EmpID');
            $table->string('type');
            $table->string('pyear');
            $table->string('pmonth'); 
            $table->float('amount_to_deduct')->default(0);
            $table->integer('exclude_loans')->default(0);
            $table->integer('exclude_advances')->default(0);
            $table->integer('remove_absences')->default(0);
            $table->integer('indefinite')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_custom_deductions_payroll');
    }
};
