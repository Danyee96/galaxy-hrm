<?php

use App\Models\PayrollEntry;
use App\Models\PayrollRun;
use Illuminate\Database\Eloquent\Collection;

it('totals only payable balances without changing employee amounts', function (array $balances, string $expected) {
    $run = Mockery::mock(PayrollRun::class)->makePartial();
    $run->shouldReceive('save')->once()->andReturnTrue();
    $entries = new Collection(array_map(fn ($balance) => new PayrollEntry([
        'gross_pay' => 40000,
        'total_deductions' => 40000 - $balance,
        'net_pay' => $balance,
    ]), $balances));
    $original = $entries->toArray();
    $run->setRelation('payrollEntries', $entries);

    $run->calculateTotals();

    expect($run->total_net_pay)->toBe($expected)
        ->and($run->employee_count)->toBe(count($balances))
        ->and((float) $run->total_gross_pay)->toBe((float) (40000 * count($balances)))
        ->and((float) $run->total_deductions)->toBe((float) array_sum(array_map(fn ($balance) => 40000 - $balance, $balances)))
        ->and($entries->toArray())->toBe($original);
})->with([
    'mixed balances' => [[25000, -18412, 12500.75, 0], '37500.75'],
    'negative balances only' => [[-18412, -500], '0.00'],
    'positive balances only' => [[1000.25, 2000.50], '3000.75'],
    'empty run' => [[], '0.00'],
]);
