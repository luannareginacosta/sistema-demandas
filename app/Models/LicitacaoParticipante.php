<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicitacaoParticipante extends Model
{
    protected $table = 'licitacao_participantes';

    protected $fillable = [
        'licitacao_id',
        'agente_id',        // empresa
        'valor_proposta',
        'classificacao',    // 1 = vencedor
        'habilitada',       // bool/int
        'observacao',
    ];

    protected $casts = [
        'valor_proposta' => 'decimal:2',
        'habilitada'     => 'boolean',
    ];

    public function licitacao()
    {
        return $this->belongsTo(Licitacao::class);
    }

    /** Empresa/Agente do participante */
    public function agente()
    {
        return $this->belongsTo(Agente::class, 'agente_id');
    }

    /** Alias semântico */
    public function empresa()
    {
        return $this->agente();
    }
}
