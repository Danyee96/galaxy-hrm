<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('payroll_runs')->update([
            'total_net_pay' => DB::raw('(SELECT COALESCE(SUM(CASE WHEN net_pay > 0 THEN net_pay ELSE 0 END), 0) FROM payroll_entries WHERE payroll_entries.payroll_run_id = payroll_runs.id)'),
        ]);
    }

    public function down(): void
    {
        DB::table('payroll_runs')->update([
            'total_net_pay' => DB::raw('(SELECT COALESCE(SUM(net_pay), 0) FROM payroll_entries WHERE payroll_entries.payroll_run_id = payroll_runs.id)'),
        ]);
    }
};
