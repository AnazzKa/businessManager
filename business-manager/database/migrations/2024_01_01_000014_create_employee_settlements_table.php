<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_settlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('employee_id');
            $table->string('settlement_number');
            $table->date('period_start');
            $table->date('period_end');
            $table->bigInteger('advance_given')->default(0);
            $table->bigInteger('approved_expenses')->default(0);
            $table->bigInteger('cash_returned')->default(0);
            $table->bigInteger('advance_balance')->default(0);
            $table->bigInteger('wages_earned')->default(0);
            $table->bigInteger('salary_paid')->default(0);
            $table->bigInteger('salary_balance')->default(0);
            $table->bigInteger('adjustments')->default(0);
            $table->bigInteger('total_paid')->default(0);
            $table->date('settlement_date');
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
            $table->index(['employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_settlements');
    }
};
