<?php

namespace App\Notifications;

use App\Models\Demanda;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class DemandOverdueNotification extends Notification // implements ShouldQueue
{
    use Queueable;

    public function __construct(public Demanda $demanda) {}

    public function via($notifiable): array
    {
        return ['database']; // pode adicionar 'mail' se quiser
    }

    public function toDatabase($notifiable): array
    {
        $url = route('demanda.edit', $this->demanda->id);
        $protocolo = $this->demanda->protocolo ?? '—';

        return [
            'title'   => "Demanda vencida — Protocolo {$protocolo}",
            'message' => "A demanda \"{$this->demanda->titulo}\" (protocolo {$protocolo}) está vencida.",
            'demanda_id' => $this->demanda->id,
            'url'     => $url,
            'icon'    => 'warning',
            'color'   => 'danger',
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = route('demanda.edit', $this->demanda->id);
        $protocolo = $this->demanda->protocolo ?? '—';

        return (new MailMessage)
            ->subject("Demanda vencida — Protocolo {$protocolo}")
            ->line("A demanda \"{$this->demanda->titulo}\" está vencida.")
            ->line("Protocolo: {$protocolo}")
            ->action('Abrir demanda', $url);
    }
}
