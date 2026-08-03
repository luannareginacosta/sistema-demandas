<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Demanda;
use App\Models\User;
use Carbon\Carbon;

class NotificarDemandasVencimento extends Command
{
    protected $signature = 'demandas:notificar-vencimento';
    protected $description = 'Notifica responsável sobre demandas próximas do vencimento';

    public function handle()
    {
        $hoje = Carbon::today();
        $limite = $hoje->copy()->addDays(1); // notificar se vence hoje ou amanhã

        $lista = Demanda::query()
            ->whereIn('status', ['pendente', 'encaminhado', 'standby'])
            ->whereNotNull('data_inicio')
            ->select('id','titulo','responsavel_id','data_inicio','qtde_dias')
            ->get()
            ->filter(function($d){
                $qtd = (int)($d->qtde_dias ?? 0);
                if ($qtd <= 0) return false;
                $due = \Carbon\Carbon::parse($d->data_inicio)->addDays(max($qtd-1,0));
                $d->due = $due;
                return true;
            })
            ->filter(function($d) use ($hoje, $limite){
                return $d->due->between($hoje, $limite);
            });

        foreach ($lista as $d) {
            if (!$d->responsavel_id) continue;
            $u = User::find($d->responsavel_id);
            if (!$u) continue;

            $u->notify(new \App\Notifications\NewDemandAssignedNotification(
                $d,
                "Demanda próxima do vencimento ({$d->due->format('d/m/Y')})"
            ));
        }

        $this->info('Notificações de vencimento enviadas.');
        return Command::SUCCESS;
    }
}
