<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('customer_id');
            $table->uuid('building_id')->nullable();
            $table->string('project_code')->nullable();
            $table->string('project_name');
            $table->string('work_type', 30);
            $table->string('project_type', 30);
            $table->text('description')->nullable();
            $table->date('start_date')->nullable();
            $table->date('expected_completion_date')->nullable();
            $table->date('actual_completion_date')->nullable();
            $table->bigInteger('contract_amount')->default(0);
            $table->bigInteger('estimated_budget')->default(0);
            $table->string('status', 30)->default('planning');
            $table->decimal('progress_percentage', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->foreign('building_id')->references('id')->on('buildings')->nullOnDelete();
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
