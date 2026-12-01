<?php

use App\Models\ApiRawPayload;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Planification (lancée chaque minute par `php artisan schedule:work` ou le cron du conteneur)
|--------------------------------------------------------------------------
|
| Lecture seule : ces tâches récupèrent des données, elles ne publient jamais rien.
| Les relevés de métriques sont fréquents mais ne visent que les publications « dues »
| (fréquence selon l'âge, jalons 1 h / 24 h / 7 j / 30 j).
|
*/

Schedule::command('creatoros:sync token_refresh')->hourly()->withoutOverlapping();
Schedule::command('creatoros:sync publications')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('creatoros:sync metrics')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('creatoros:sync profile')->everySixHours()->withoutOverlapping();
Schedule::command('creatoros:sync daily_metrics')->dailyAt('06:00')->withoutOverlapping();

Schedule::command('creatoros:health')->hourly();
Schedule::command('creatoros:backup')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [ApiRawPayload::class]])->dailyAt('03:30');
