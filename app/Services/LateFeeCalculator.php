<?php

namespace App\Services;

use App\Models\Installment;
use Carbon\CarbonInterface;

class LateFeeCalculator
{
    private const BPS = 10_000;

    private const DAYS_IN_MONTH = 30;

    /**
     * Valor devido na data: parcela + multa fixa + juros simples por dia de atraso.
     */
    public function amountDue(Installment $installment, CarbonInterface $date): int
    {
        $amount = $installment->amount_cents;
        $daysLate = $this->daysLate($installment->due_date, $date);

        if ($daysLate === 0) {
            return $amount;
        }

        $charge = $installment->charge;
        $fine = $this->roundedDivision($amount * $charge->fine_bps, self::BPS);
        $interest = $this->roundedDivision(
            $amount * $charge->monthly_interest_bps * $daysLate,
            self::BPS * self::DAYS_IN_MONTH,
        );

        return $amount + $fine + $interest;
    }

    private function daysLate(CarbonInterface $dueDate, CarbonInterface $date): int
    {
        $day = $date->toImmutable()->setTimezone(config('app.timezone'))->startOfDay();

        return max(0, (int) round($dueDate->startOfDay()->diffInDays($day)));
    }

    /** Divisão inteira arredondando metade para cima, sem passar por float. */
    private function roundedDivision(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }
}
