<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('baselines', 'change_request_id')) {
            DB::table('baselines')
                ->whereNotNull('change_request_id')
                ->whereRaw('LENGTH(change_request_id) <> 36')
                ->update(['change_request_id' => null]);

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE baselines MODIFY COLUMN change_request_id CHAR(36) NULL');
            } else {
                Schema::table('baselines', function (Blueprint $table) {
                    $table->uuid('change_request_id')->nullable()->change();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('baselines', 'change_request_id')) {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE baselines MODIFY COLUMN change_request_id VARCHAR(100) NULL');
            } else {
                Schema::table('baselines', function (Blueprint $table) {
                    $table->string('change_request_id', 100)->nullable()->change();
                });
            }
        }
    }
};
