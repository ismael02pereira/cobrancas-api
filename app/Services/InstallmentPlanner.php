<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class InstallmentPlanner
{
    /**
     * Divide o total em parcelas mensais. Os centavos que sobram da divisão
     * ficam na última parcela, para a soma bater sempre com o total.
     *
     * @return list<array{number: int, due_date: CarbonImmutable, amount_cents: int}>
     */
    public function plan(int $totalCents, int $count, CarbonImmutable $firstDueDate): array
    {
        if ($count < 1 || $totalCents < $count) {
            throw new InvalidArgumentException('Cada parcela precisa ter pelo menos 1 centavo.');
        }

        $base = intdiv($totalCents, $count);
        $plan = [];

        for ($i = 0; $i < $count; $i++) {
            $isLast = $i === $count - 1;

            $plan[] = [
                'number' => $i + 1,
                // Sem overflow: 31/01 + 1 mês vira 28/02, e não 03/03.
                'due_date' => $firstDueDate->addMonthsNoOverflow($i),
                'amount_cents' => $isLast ? $totalCents - $base * ($count - 1) : $base,
            ];
        }

        return $plan;
    }
}
