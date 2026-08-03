<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Demanda;
use App\Notifications\DemandOverdueNotification;
use Carbon\Carbon;

class NotificarDemandasVencidas extends Command
{
    protected $signature = 'demandas:notificar-vencidas';
    protected $description = 'Notifica responsáveis por demandas vencidas.';

    public function handle()
    {
        $hoje = Carbon::today();

        // busca demandas pendentes cujo prazo já passou
        $demandas = Demanda::where('status', '!=', 'concluido')
            ->whereDate('data_fim', '<', $hoje)
            ->with('responsavel')
            ->get();

        $total = 0;

        foreach ($demandas as $d) {
            if (!$d->responsavel) continue;

            $d->responsavel->notify(new DemandOverdueNotification($d));
            $total++;
        }

        $this->info("Notificações enviadas: {$total}");
    }
}
