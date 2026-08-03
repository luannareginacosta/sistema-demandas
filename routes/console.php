<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| Aqui você registra comandos customizados e agendamentos para o Artisan.
| No Laravel 11, o agendamento é feito diretamente aqui via `Schedule::command()`.
|
*/

// Comando de exemplo do Laravel
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Exibe uma citação inspiradora');

// -------------------------------------------------------------------------
// 🕒 AGENDAMENTOS AUTOMÁTICOS
// -------------------------------------------------------------------------

// Notificar responsáveis sobre demandas que estão próximas do vencimento
Schedule::command('demandas:notificar-vencimento')
    ->dailyAt('08:00')
    ->timezone('America/Fortaleza')
    ->withoutOverlapping()
    ->description('Notifica responsáveis sobre demandas próximas do vencimento');

// Durante desenvolvimento, executa a cada minuto para testar (pode remover depois)
if (app()->environment('local')) {
    Schedule::command('demandas:notificar-vencimento')
        ->everyMinute()
        ->timezone('America/Fortaleza')
        ->withoutOverlapping()
        ->description('TESTE: notifica responsáveis a cada minuto no ambiente local');
}

Schedule::command('demandas:notificar-vencidas')
    ->dailyAt('08:30')
    ->timezone('America/Fortaleza')
    ->withoutOverlapping()
    ->description('Notifica responsáveis sobre demandas vencidas');

// Durante desenvolvimento, executa a cada 2 minutos para teste
if (app()->environment('local')) {
    Schedule::command('demandas:notificar-vencidas')
        ->everyTwoMinutes()
        ->timezone('America/Fortaleza')
        ->withoutOverlapping()
        ->description('TESTE: notifica responsáveis sobre demandas vencidas a cada 2 minutos no ambiente local');
}