<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $hasGuard      = Schema::hasColumn('permissions', 'guard_name');
        $hasModule     = Schema::hasColumn('permissions', 'module');
        $hasDisplay    = Schema::hasColumn('permissions', 'display_name');
        $hasTimestamps = Schema::hasColumn('permissions', 'created_at');

        $perms = [
            ['name' => 'ledger_reg_view',   'display' => 'View & Generate Ledger / Register'],
            ['name' => 'ledger_reg_print',  'display' => 'Print Ledger / Register'],
            ['name' => 'ledger_reg_export', 'display' => 'Export Ledger / Register'],
        ];

        foreach ($perms as $p) {
            if (DB::table('permissions')->where('name', $p['name'])->exists()) {
                continue;
            }

            $row = ['name' => $p['name']];
            if ($hasGuard) {
                $row['guard_name'] = 'web';
            }
            if ($hasModule) {
                $row['module'] = 'ledger_reg';
            }
            if ($hasDisplay) {
                $row['display_name'] = $p['display'];
            }
            if ($hasTimestamps) {
                $row['created_at'] = now();
                $row['updated_at'] = now();
            }

            DB::table('permissions')->insert($row);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')
                ->whereIn('name', ['ledger_reg_view', 'ledger_reg_print', 'ledger_reg_export'])
                ->delete();
        }
    }
};
