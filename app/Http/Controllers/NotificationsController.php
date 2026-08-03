<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationsController extends Controller
{
    /**
     * GET /notifications?status=all|read|unread&type=FQCN&q=texto
     */
    public function index(Request $request)
    {
        $user   = $request->user();
        $status = $request->get('status'); // all|read|unread
        $type   = $request->get('type');   // FQCN, ex: App\Notifications\ChatMessageReceived
        $q      = trim((string) $request->get('q', ''));

        $query = $user->notifications()
            ->when($type, fn($q2) => $q2->where('type', $type))
            ->orderByDesc('created_at');

        if ($status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($status === 'read') {
            $query->whereNotNull('read_at');
        }

        // Paginação e transformação amigável
        $notifications = $query->paginate(10)->through(function ($n) use ($q) {
            // data pode vir como array (cast) ou string JSON
            $data = is_array($n->data) ? $n->data : (json_decode($n->data ?? '{}', true) ?: []);

            // Mapa de tipos -> rótulos
            $typeMap = [
                'App\\Notifications\\DemandOverdueNotification'      => 'Demanda vencida',
                'App\\Notifications\\NewDemandAssignedNotification'  => 'Nova demanda atribuída',
                'App\\Notifications\\DemandDueSoonNotification'      => 'Demanda próxima do vencimento',
                'App\\Notifications\\ChatMessageReceived'            => 'Mensagem do chat',
            ];

            // Ícone/cor padrão + overrides
            $icon  = $data['icon']  ?? 'notifications';
            $color = $data['color'] ?? 'primary';

            switch ($n->type) {
                case 'App\\Notifications\\DemandOverdueNotification':
                    $icon = 'warning'; $color = 'danger'; break;
                case 'App\\Notifications\\NewDemandAssignedNotification':
                    $icon = 'mark_email_unread'; $color = 'primary'; break;
                case 'App\\Notifications\\DemandDueSoonNotification':
                    $icon = 'schedule'; $color = 'warning'; break;
                case 'App\\Notifications\\ChatMessageReceived':
                    $icon = 'mail'; $color = 'primary'; break;
            }

            // Campos amigáveis para exibição
            $n->friendly_type = $typeMap[$n->type] ?? 'Notificação';
            $n->icon          = $icon;
            $n->color         = $color;

            // Título e mensagem
            $n->title    = $data['title']    ?? $n->friendly_type;
            $n->message  = $data['message']
                        ?? ($data['content']
                        ?? ($data['body'] ?? ''));
            $n->protocolo = $data['protocolo'] ?? null;

            // Link de destino
            // - se vier 'url' no payload, usa;
            // - se for chat e não houver 'url', manda para notifications.index filtrado pelo type de chat
            if (!empty($data['url'])) {
                $n->url = $data['url'];
            } elseif ($n->type === 'App\\Notifications\\ChatMessageReceived') {
                $n->url = route('notifications.index', ['type' => 'App\\Notifications\\ChatMessageReceived']);
            } else {
                $n->url = route('notifications.index');
            }

            // Filtro de busca simples (q) em título/mensagem – feito pós-carregamento
            if ($q !== '') {
                $haystack = mb_strtolower(($n->title ?? '') . ' ' . ($n->message ?? ''), 'UTF-8');
                $needle   = mb_strtolower($q, 'UTF-8');
                $n->hidden_by_search = (mb_strpos($haystack, $needle) === false);
            } else {
                $n->hidden_by_search = false;
            }

            return $n;
        });

        return view('notifications.index', compact('notifications', 'status', 'type', 'q'));
    }

    /**
     * POST /notifications/mark-all-read  (opcionalmente com ?type=... ou only=chat)
     * Marca como lidas (read_at) conforme filtros.
     */
    public function markAllRead(Request $request)
    {
        $user = $request->user();
        $type = $request->input('type');     // FQCN
        $only = $request->input('only');     // 'chat' para atalho

        $q = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at');

        if ($only === 'chat') {
            $q->where('type', 'App\\Notifications\\ChatMessageReceived');
        }

        if ($type) {
            $q->where('type', $type);
        }

        $q->update(['read_at' => now(), 'updated_at' => now()]);

        return back()->with('ok', 'Notificações marcadas como lidas.');
    }

    /**
     * POST /notifications/{id}/read
     */
    public function markRead(Request $request, string $id)
    {
        $n = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        if (is_null($n->read_at)) {
            $n->markAsRead();
        }

        return back();
    }

    /**
     * POST /notifications/clear  (usada no dropdown “Limpar todas”)
     * Esta versão NÃO apaga: apenas marca como lidas respeitando filtros.
     * Aceita: only=chat  OU  type=FQCN
     */
    public function clear(Request $request)
    {
        $user = $request->user();
        $type = $request->input('type'); // FQCN
        $only = $request->input('only'); // 'chat'

        $q = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at');

        if ($only === 'chat') {
            $q->where('type', 'App\\Notifications\\ChatMessageReceived');
        }

        if ($type) {
            $q->where('type', $type);
        }

        $q->update(['read_at' => now(), 'updated_at' => now()]);

        return back()->with('ok', 'Notificações marcadas como lidas.');
    }

    /**
     * POST /notifications/clear-all
     * APAGA definitivamente as notificações (use com cuidado).
     * Aceita filtros opcionais para apagar só um tipo.
     */
    public function clearAll(Request $request)
    {
        $user = $request->user();
        $type = $request->input('type'); // FQCN
        $only = $request->input('only'); // 'chat'

        $q = $user->notifications();

        if ($only === 'chat') {
            $q->where('type', 'App\\Notifications\\ChatMessageReceived');
        }

        if ($type) {
            $q->where('type', $type);
        }

        $q->delete();

        return back()->with('ok', 'Notificações removidas.');
    }
}
