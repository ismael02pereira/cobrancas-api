<?php

use App\Services\LateFeeCalculator;
use Carbon\CarbonImmutable;

// Parcela de R$ 100,00 com vencimento em 10/03/2026, multa de 2% e juros de 1% ao mês.
it('calcula o valor devido na data', function (string $date, int $expected) {
    $installment = createCharge()->installments()->with('charge')->first();

    expect(app(LateFeeCalculator::class)->amountDue($installment, CarbonImmutable::parse($date)))->toBe($expected);
})->with([
    'antes do vencimento' => ['2026-03-01', 10_000],
    'no último minuto do vencimento' => ['2026-03-10 23:59:59', 10_000],
    '1 dia de atraso: 200 de multa + 3 de juros' => ['2026-03-11', 10_203],
    '30 dias de atraso: 200 de multa + 100 de juros' => ['2026-04-09', 10_300],
]);

it('usa o fuso do Brasil para decidir se a parcela venceu', function () {
    $installment = createCharge()->installments()->with('charge')->first();
    $lateNightInBrazil = CarbonImmutable::parse('2026-03-11T01:30:00Z'); // 10/03 às 22h30 em São Paulo

    expect(app(LateFeeCalculator::class)->amountDue($installment, $lateNightInBrazil))->toBe(10_000);
});
