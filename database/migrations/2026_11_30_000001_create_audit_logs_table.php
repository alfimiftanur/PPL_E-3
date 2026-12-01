<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('event_id')->primary();
            $table->timestamp('occurred_at');
            $table->string('service', 64);
            $table->string('service_version', 64)->nullable();
            $table->uuid('actor_id');
            $table->string('actor_role', 32);
            $table->string('action', 64);
            $table->string('entity_type', 32);
            $table->uuid('entity_id')->nullable();
            $table->uuid('project_id')->nullable()->index();
            $table->enum('result', ['BERHASIL', 'DITOLAK']);
            $table->string('reason', 64)->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('correlation_id', 64)->index();
            $table->string('request_method', 16);
            $table->string('request_path', 255);

            $table->index(['project_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
