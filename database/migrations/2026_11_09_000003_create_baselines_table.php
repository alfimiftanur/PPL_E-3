<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baselines', function (Blueprint $table) {
            $table->uuid('baseline_id')->primary();
            $table->uuid('project_id');
            $table->uuid('analysis_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->date('baseline_date')->nullable();
            $table->string('status', 32)->default('DRAFT');
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedTinyInteger('simulator_mode')->default(1);
            $table->boolean('is_complete')->default(true);
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('project_id')->references('project_id')->on('projects')->onDelete('cascade');
            $table->foreign('analysis_id')->references('analysis_id')->on('initial_analyses')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baselines');
    }
};
