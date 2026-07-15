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
        Schema::connection('sqlsrv')->create('tbl_defined_gross', function (Blueprint $table) {
            $table->id('uniqueid');
            $table->string('EmpID');
            $table->float('gross')->default(0);
            $table->integer('status')->default(0); //0 ongoing 1 cancelled
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('sqlsrv')->dropIfExists('tbl_defined_gross');
    }
};
