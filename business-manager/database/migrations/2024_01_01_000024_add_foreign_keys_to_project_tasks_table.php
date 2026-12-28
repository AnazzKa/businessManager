<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->foreign('assigned_employee_id')->references('id')->on('employees')->nullOnDelete();
        });

        Schema::table('customer_payments', function (Blueprint $table) {
            $table->foreign('account_id')->references('id')->on('accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->dropForeign(['assigned_employee_id']);
        });

        Schema::table('customer_payments', function (Blueprint $table) {
            $table->dropForeign(['account_id']);
        });
    }
};
