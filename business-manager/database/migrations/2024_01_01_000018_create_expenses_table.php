<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('project_id')->nullable();
            $table->uuid('employee_id')->nullable();
            $table->uuid('supplier_id')->nullable();
            $table->string('category');
            $table->string('expense_title');
            $table->text('description')->nullable();
            $table->bigInteger('amount');
            $table->date('expense_date');
            $table->string('payment_method');
            $table->uuid('account_id')->nullable();
            $table->string('paid_by')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('status')->default('active');
            $table->uuid('transaction_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->foreign('employee_id')->references('id')->on('employees')->nullOnDelete();
            $table->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete();
            $table->foreign('account_id')->references('id')->on('accounts')->nullOnDelete();
            $table->index(['user_id', 'project_id']);
            $table->index(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
