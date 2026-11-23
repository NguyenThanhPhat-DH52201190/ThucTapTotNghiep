<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('mtp', 'cutoff_time')) {
            Schema::table('mtp', function (Blueprint $table) {
                $table->dateTime('cutoff_time')->nullable()->after('Confirm_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mtp', 'cutoff_time')) {
            Schema::table('mtp', function (Blueprint $table) {
                $table->dropColumn('cutoff_time');
            });
        }
    }
};
