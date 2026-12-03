<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

it('updates existing run totals without changing entries and can roll back', function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    Schema::create('payroll_runs', function (Blueprint $table) {
        $table->id();
        $table->decimal('total_net_pay', 14, 2)->default(0);
    });
    Schema::create('payroll_entries', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('payroll_run_id');
        $table->decimal('net_pay', 14, 2);
    });
    DB::table('payroll_runs')->insert([
        ['id' => 1, 'total_net_pay' => 6588],
        ['id' => 2, 'total_net_pay' => -500],
        ['id' => 3, 'total_net_pay' => 0],
    ]);
    DB::table('payroll_entries')->insert([
        ['payroll_run_id' => 1, 'net_pay' => 25000],
        ['payroll_run_id' => 1, 'net_pay' => -18412],
        ['payroll_run_id' => 2, 'net_pay' => -500],
    ]);
    $original = DB::table('payroll_entries')->orderBy('id')->get()->toJson();
    $migration = require database_path('migrations/2026_12_03_000001_exclude_negative_balances_from_payroll_totals.php');

    $migration->up();

    expect(DB::table('payroll_runs')->orderBy('id')->pluck('total_net_pay')->map(fn ($value) => (float) $value)->all())->toBe([25000.0, 0.0, 0.0])
        ->and(DB::table('payroll_entries')->orderBy('id')->get()->toJson())->toBe($original);

    $migration->down();

    expect(DB::table('payroll_runs')->orderBy('id')->pluck('total_net_pay')->map(fn ($value) => (float) $value)->all())->toBe([6588.0, -500.0, 0.0])
        ->and(DB::table('payroll_entries')->orderBy('id')->get()->toJson())->toBe($original);
});
