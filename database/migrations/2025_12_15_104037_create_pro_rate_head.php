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
        Schema::create('tbl_pro_rate_head', function (Blueprint $table) {
            $table->id();
            $table->string('EmpID');
            $table->date('effectivity_date');
            $table->date('cutoff_date')->nullable();
            $table->float('new_salary')->default(0);
            $table->float('total_receivables')->default(0);
            $table->float('total_deductions')->default(0);
            $table->float('net_amount')->default(0);
            $table->timestamps();
        });

        Schema::create('tbl_pro_rate_body', function (Blueprint $table) {
            $table->id();
            $table->string('headuid');
            $table->string('pmonth');
            $table->string('pyear');
            $table->string('type');
            $table->float('old')->default(0);
            $table->float('new')->default(0);
            $table->float('difference')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_pro_rate_head');
        Schema::dropIfExists('tbl_pro_rate_body');
    }
};
