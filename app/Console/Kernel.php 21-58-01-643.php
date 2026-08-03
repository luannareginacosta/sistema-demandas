<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Defina os agendamentos aqui.
     */
    protected function schedule(Schedule $schedule): void
    {
        // roda diariamente às 08:00 (Fortaleza)
        $schedule->command('demandas:notificar-vencimento')
            ->dailyAt('08:00')
            ->timezone('America/Fortaleza')
            ->withoutOverlapping()
            ->onOneServer();
    }

    /**
     * Registre os comandos da aplicação.
     */
    protected function commands(): void
    {
        // carrega automaticamente app/Console/Commands/*
        $this->load(__DIR__ . '/Commands');

        // mantém suporte a routes/console.php (se você usar)
        require base_path('routes/console.php');
    }
}
