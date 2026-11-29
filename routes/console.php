<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rappels d'échéance d'abonnement aux patrons, chaque matin (heure d'Abidjan = UTC)
Schedule::command('subscriptions:remind')->dailyAt('09:00')->withoutOverlapping();

// Inscrits seuls abandonnés (essai fini depuis 30 jours, jamais payés, pas « Intéressé »)
Schedule::command('restaurants:prune-abandoned')->dailyAt('04:00')->withoutOverlapping();
