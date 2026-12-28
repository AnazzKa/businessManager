<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('employee_id');
            $table->uuid('project_id')->nullable();
            $table->uuid('advance_id')->nullable();
            $table->string('expense_category');
            $table->date('expense_date');
            $table->text('description')->nullable();
            $table->bigInteger('amount');
            $table->string('payment_source', 30);
            $table->string('bill_path')->nullable();
            $table->string('approval_status', 20)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->foreign('advance_id')->references('id')->on('employee_advances')->nullOnDelete();
            $table->index(['employee_id', 'approval_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_expenses');
    }
};
