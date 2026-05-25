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
        Schema::create('pagibig', function (Blueprint $table) {
            $table->id('pagibig_id')->autoIncrement();
            $table->decimal('employee_rate', 5, 2)->default(1.00);
            $table->decimal('employer_rate', 5, 2)->default(2.00);
            $table->decimal('maximum_contribution', 10, 2)->default(100.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagibig');
    }
};
