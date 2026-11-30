<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technical_plans', function (Blueprint $table) {
            $table->uuid('estimate_id')->primary();
            $table->uuid('baseline_id');
            $table->uuid('row_id');
            $table->decimal('estimate_hours', 8, 2);
            $table->uuid('estimated_by');
            $table->timestamps();

            $table->foreign('baseline_id')->references('baseline_id')->on('baselines')->onDelete('cascade');
            $table->foreign('row_id')->references('row_id')->on('baseline_matrix_rows')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_plans');
    }
};
