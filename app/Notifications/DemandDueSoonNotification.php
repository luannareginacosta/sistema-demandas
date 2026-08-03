<?php
// app/Notifications/DemandDueSoonNotification.php
namespace App\Notifications;

use App\Models\Demanda;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DemandDueSoonNotification extends Notification
{
    use Queueable;

    public function __construct(public Demanda $demanda, public int $daysLeft) {}

    public function via($notifiable) { return ['database']; }

    public function toDatabase($notifiable): array
    {
        $dias = max(0, (int)($this->demanda->qtde_dias ?? 0) - 1);
        $due = $this->demanda->data_inicio
            ? \Carbon\Carbon::parse($this->demanda->data_inicio)->addDays($dias)->toDateTimeString()
            : null;

        return [
            'title'       => 'Sua demanda está perto de vencer',
            'message'     => "Demanda #{$this->demanda->id} – {$this->demanda->titulo} vence em {$this->daysLeft} dia(s).",
            'type'        => 'due_soon',
            'demanda_id'  => $this->demanda->id,
            'due_in_days' => $this->daysLeft,
            'due_at'      => $due,
            'status'      => $this->demanda->status,
            'route'       => route('demanda.show', $this->demanda->id),
        ];
    }
}
