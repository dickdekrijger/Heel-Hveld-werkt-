<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('alerts:weekly')->fridays()->at('08:00')->timezone('Europe/Amsterdam');
Schedule::command('vacancies:close-expired')->dailyAt('00:15')->timezone('Europe/Amsterdam');
