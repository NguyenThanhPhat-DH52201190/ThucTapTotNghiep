<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mtp', 'highlight_color')) {
            Schema::table('mtp', function (Blueprint $table) {
                $table->string('highlight_color', 10)->nullable()->after('is_manually_highlighted');
            });
        }

        if (Schema::hasColumn('mtp', 'is_manually_highlighted')) {
            DB::table('mtp')->where('is_manually_highlighted', true)
                ->whereNull('highlight_color')->update(['highlight_color' => 'yellow']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mtp', 'highlight_color')) {
            Schema::table('mtp', function (Blueprint $table) {
                $table->dropColumn('highlight_color');
            });
        }
    }
};
