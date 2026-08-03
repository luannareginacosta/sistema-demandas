<?php
// app/Models/ChatMessage.php
namespace App\Models;

use App\Traits\BelongsToCliente;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use BelongsToCliente;

    protected $table = 'chat_messages';

    // agora inclui o destinatario_id
    protected $fillable = [
        'user_id',          // remetente
        'destinatario_id',  // destinatário
        'body',
        'cliente_id',
    ];

    // Relacionamentos
    public function remetente()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function destinatario()
    {
        return $this->belongsTo(User::class, 'destinatario_id');
    }

    // Scopes úteis
    /** Mensagens entre dois usuários (ida e volta) */
    public function scopeDialogo($q, int $meId, int $otherId)
    {
        return $q->where(function ($w) use ($meId, $otherId) {
            $w->where('user_id', $meId)->where('destinatario_id', $otherId);
        })->orWhere(function ($w) use ($meId, $otherId) {
            $w->where('user_id', $otherId)->where('destinatario_id', $meId);
        });
    }

    /** Caixa de entrada: tudo que foi enviado para $meId */
    public function scopeInboxFor($q, int $meId)
    {
        return $q->where('destinatario_id', $meId);
    }

    /** Enviadas por $meId */
    public function scopeSentBy($q, int $meId)
    {
        return $q->where('user_id', $meId);
    }
}
