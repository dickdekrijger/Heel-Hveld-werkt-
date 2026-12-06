<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('alerts:weekly')->fridays()->at('08:00')->timezone('Europe/Amsterdam');
Schedule::command('vacancies:close-expired')->dailyAt('00:15')->timezone('Europe/Amsterdam');
Schedule::command('invoices:remind')->weekdays()->at('09:10')->timezone('Europe/Amsterdam');
Schedule::command('jortt:invoices')->dailyAt('06:40')->timezone('Europe/Amsterdam');
Schedule::command('companies:claim-pages')->dailyAt('09:20')->timezone('Europe/Amsterdam');
