<?php

namespace App\Console\Commands;

use App\Enums\InstallmentStatus;
use App\Models\Installment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('installments:mark-overdue')]
#[Description('Marca como vencidas as parcelas pendentes com vencimento anterior a hoje')]
class MarkOverdueInstallments extends Command
{
    public function handle(): int
    {
        $count = Installment::query()
            ->where('status', InstallmentStatus::Pending)
            ->whereDate('due_date', '<', today())
            ->update(['status' => InstallmentStatus::Overdue]);

        $this->info("{$count} parcela(s) marcada(s) como vencida(s).");

        return self::SUCCESS;
    }
}
