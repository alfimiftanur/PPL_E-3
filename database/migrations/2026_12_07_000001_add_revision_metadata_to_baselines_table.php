<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('baselines', function (Blueprint $table) {
            if (! Schema::hasColumn('baselines', 'change_request_id')) {
                $table->string('change_request_id', 100)->nullable()->after('created_by');
            }
            if (! Schema::hasColumn('baselines', 'revision_reason')) {
                $table->text('revision_reason')->nullable()->after('change_request_id');
            }
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && Schema::hasTable('baseline_items')) {
            DB::statement("ALTER TABLE baseline_items MODIFY COLUMN type ENUM('SCOPE', 'DELIVERABLE', 'TIMELINE') NOT NULL DEFAULT 'SCOPE'");
        }
    }

    public function down(): void
    {
        Schema::table('baselines', function (Blueprint $table) {
            $drops = [];
            if (Schema::hasColumn('baselines', 'revision_reason')) {
                $drops[] = 'revision_reason';
            }
            if (Schema::hasColumn('baselines', 'change_request_id')) {
                $drops[] = 'change_request_id';
            }
            if (! empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};
