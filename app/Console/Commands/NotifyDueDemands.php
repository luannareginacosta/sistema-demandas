<?php


// app/Console/Commands/NotifyDueDemands.php
namespace App\Console\Commands;

use App\Models\Demanda;
use App\Models\User;
use App\Notifications\DemandDueSoonNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class NotifyDueDemands extends Command
{
    protected $signature = 'demanda:due-notify {--days=1}';
    protected $description = 'Notifica responsáveis por demandas que vencem em X dias (padrão: 1 dia)';

    public function handle(): int
    {
        $days = (int)$this->option('days') ?: 1;
        $today = Carbon::today();

        // due_date = data_inicio + (qtde_dias - 1)
        $demandas = Demanda::query()
            ->whereIn('status', ['pendente','encaminhado','standby'])
            ->whereNotNull('data_inicio')
            ->whereNotNull('qtde_dias')
            ->where('qtde_dias', '>', 0)
            ->whereNotNull('responsavel_id')
            ->get()
            ->filter(function($d) use ($today, $days) {
                $due = Carbon::parse($d->data_inicio)->addDays(max(0, (int)$d->qtde_dias - 1))->startOfDay();
                $diff = $today->diffInDays($due, false); // negativo se já passou
                return $diff === $days;
            });

        foreach ($demandas as $d) {
            /** @var User|null $user */
            $user = User::find($d->responsavel_id);
            if (!$user) continue;

            // evita notificações duplicadas nas últimas 24h para esta demanda/tipo
            $already = $user->notifications()
                ->where('type', \App\Notifications\DemandDueSoonNotification::class)
                ->whereJsonContains('data->demanda_id', $d->id)
                ->where('created_at', '>=', now()->subDay())
                ->exists();

            if (!$already) {
                $user->notify(new DemandDueSoonNotification($d, $days));
            }
        }

        $this->info("Notificações enviadas para {$demandas->count()} demanda(s) com vencimento em {$days} dia(s).");
        return self::SUCCESS;
    }
}
