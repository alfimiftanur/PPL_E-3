<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('baseline_matrix_rows', function (Blueprint $table) {
            if (! Schema::hasColumn('baseline_matrix_rows', 'complexity')) {
                $table->string('complexity', 20)->nullable()->after('pic_role');
            }
        });
    }

    public function down(): void
    {
        Schema::table('baseline_matrix_rows', function (Blueprint $table) {
            if (Schema::hasColumn('baseline_matrix_rows', 'complexity')) {
                $table->dropColumn('complexity');
            }
        });
    }
};
