<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('customer_id');
            $table->uuid('project_id')->nullable();
            $table->string('payment_number');
            $table->date('payment_date');
            $table->bigInteger('amount');
            $table->string('payment_type');
            $table->string('payment_method');
            $table->uuid('account_id')->nullable();
            $table->string('reference_number')->nullable();
            $table->text('description')->nullable();
            $table->string('receipt_number')->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('status')->default('confirmed');
            $table->uuid('transaction_id')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->index(['customer_id', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_payments');
    }
};
