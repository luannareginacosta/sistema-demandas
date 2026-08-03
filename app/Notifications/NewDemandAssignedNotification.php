<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewDemandAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(public $demanda, public string $motivo = 'Nova demanda atribuída') {}

    public function via($notifiable)
    {
        return ['database']; // grava direto na tabela notifications
    }

    public function toDatabase($notifiable)
    {
        return [
            'title'      => 'Você tem uma nova demanda',
            'message'    => "{$this->motivo}: {$this->demanda->titulo}",
            'demanda_id' => $this->demanda->id,
            'icon'       => 'task_alt',
            'color'      => 'info',
        ];
    }
}
