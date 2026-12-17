<?php

use App\Services\InstallmentPlanner;
use Carbon\CarbonImmutable;

it('deixa os centavos restantes na última parcela', function () {
    $plan = (new InstallmentPlanner)->plan(10_000, 3, CarbonImmutable::parse('2026-01-10'));

    expect(array_column($plan, 'amount_cents'))->toBe([3333, 3333, 3334]);
});

it('mantém a soma das parcelas igual ao total', function (int $total, int $count) {
    $plan = (new InstallmentPlanner)->plan($total, $count, CarbonImmutable::parse('2026-01-10'));

    expect(array_sum(array_column($plan, 'amount_cents')))->toBe($total)
        ->and($plan)->toHaveCount($count);
})->with([[100, 60], [99_999, 7], [123_457, 12], [500, 1]]);

it('não pula fevereiro quando o vencimento é dia 31', function () {
    $plan = (new InstallmentPlanner)->plan(30_000, 3, CarbonImmutable::parse('2026-01-31'));

    expect(array_map(fn ($item) => $item['due_date']->toDateString(), $plan))
        ->toBe(['2026-01-31', '2026-02-28', '2026-03-31']);
});

it('recusa parcelas sem valor', function () {
    (new InstallmentPlanner)->plan(2, 3, CarbonImmutable::parse('2026-01-10'));
})->throws(InvalidArgumentException::class);
