<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('subcon_contracts')) {
            return;
        }

        if (!Schema::hasColumn('subcon_contracts', 'contract_cs_no')) {
            Schema::table('subcon_contracts', function (Blueprint $table) {
                $table->string('contract_cs_no', 100)->nullable()->after('mtp_id');
            });
        }

        DB::table('subcon_contracts')->whereNull('contract_cs_no')->orderBy('id')->chunkById(500, function ($contracts) {
            $csByMtpId = DB::table('mtp')->whereIn('id', $contracts->pluck('mtp_id')->all())->pluck('CU', 'id');
            foreach ($contracts as $contract) {
                $csNo = $csByMtpId[$contract->mtp_id] ?? null;
                if ($csNo !== null) {
                    DB::table('subcon_contracts')->where('id', $contract->id)->update(['contract_cs_no' => $csNo]);
                }
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('subcon_contracts') && Schema::hasColumn('subcon_contracts', 'contract_cs_no')) {
            Schema::table('subcon_contracts', function (Blueprint $table) {
                $table->dropColumn('contract_cs_no');
            });
        }
    }
};
