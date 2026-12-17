<?php

use App\Console\Commands\MarkOverdueInstallments;
use Illuminate\Support\Facades\Schedule;

Schedule::command(MarkOverdueInstallments::class)->dailyAt('00:10');
