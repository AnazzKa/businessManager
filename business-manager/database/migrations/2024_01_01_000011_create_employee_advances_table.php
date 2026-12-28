<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_advances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('employee_id');
            $table->uuid('project_id')->nullable();
            $table->string('advance_number');
            $table->date('advance_date');
            $table->bigInteger('amount');
            $table->string('payment_method', 30);
            $table->string('reason')->nullable();
            $table->text('description')->nullable();
            $table->uuid('transaction_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->foreign('employee_id')->references('id')->on('employees')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->index(['employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_advances');
    }
};
