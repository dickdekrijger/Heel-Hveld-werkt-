<?php

namespace App\Console\Commands;

use App\Services\AlertDispatcher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('alerts:weekly')]
#[Description('Verstuur de wekelijkse vacature-alerts (elke vrijdagochtend)')]
class SendWeeklyAlerts extends Command
{
    public function handle(AlertDispatcher $dispatcher): int
    {
        $this->info($dispatcher->weekly().' alert-mails verstuurd.');

        return self::SUCCESS;
    }
}
