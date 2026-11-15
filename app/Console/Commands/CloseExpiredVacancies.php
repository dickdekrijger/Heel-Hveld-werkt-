<?php

namespace App\Console\Commands;

use App\Enums\VacancyStatus;
use App\Models\Vacancy;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('vacancies:close-expired')]
#[Description('Zet vacatures waarvan de reactietermijn verlopen is op gesloten')]
class CloseExpiredVacancies extends Command
{
    public function handle(): int
    {
        $count = Vacancy::query()
            ->where('status', VacancyStatus::Published)
            ->whereDate('closes_at', '<', today())
            ->update(['status' => VacancyStatus::Closed]);

        $this->info("{$count} vacatures gesloten.");

        return self::SUCCESS;
    }
}
