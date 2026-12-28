<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_contracts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('project_id');
            $table->string('contract_number');
            $table->string('title');
            $table->date('contract_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('completion_date')->nullable();
            $table->bigInteger('agreed_amount')->default(0);
            $table->bigInteger('advance_expected')->default(0);
            $table->text('included_work')->nullable();
            $table->text('excluded_work')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('terms_conditions')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('version_number')->default(1);
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            $table->index(['project_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_contracts');
    }
};
