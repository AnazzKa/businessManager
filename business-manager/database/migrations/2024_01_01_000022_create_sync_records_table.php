<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_uuid');
            $table->string('table_name');
            $table->uuid('record_id');
            $table->string('operation');
            $table->integer('version')->default(1);
            $table->string('payload_hash')->nullable();
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->unique(['user_id', 'device_uuid', 'record_id', 'version'], 'sync_records_unique');
            $table->index(['user_id', 'device_uuid', 'synced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_records');
    }
};
