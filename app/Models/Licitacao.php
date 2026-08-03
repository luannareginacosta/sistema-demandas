<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Licitacao extends Model
{
    protected $table = 'licitacoes';

    protected $fillable = [
        'projeto_id',
        'convenio_id',
        'numero_processo',
        'modalidade',
        'objeto',
        'data_abertura',
        'data_homologacao',
        'valor_estimado',
        'valor_homologado',
        'status',
        'situacao',
        'empresa_vencedora_id',
        'portal_link',
        'observacao',
    ];

    protected $casts = [
        'data_abertura'     => 'date',
        'data_homologacao'  => 'date',
        'valor_estimado'    => 'decimal:2',
        'valor_homologado'  => 'decimal:2',
    ];

    public function projeto()
    {
        return $this->belongsTo(Projeto::class);
    }

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    /** Empresa vencedora gravada diretamente na licitação (quando houver) */
    public function empresaVencedora()
    {
        return $this->belongsTo(Agente::class, 'empresa_vencedora_id');
    }

    /** Participantes da licitação */
    public function participantes()
    {
        return $this->hasMany(LicitacaoParticipante::class, 'licitacao_id');
    }

    /** Participantes já com a empresa carregada (eager) */
    public function participantesComEmpresa()
    {
        return $this->participantes()->with('agente');
    }

    /** Vencedor via classificação (1º lugar) */
    public function vencedor()
    {
        return $this->hasOne(LicitacaoParticipante::class, 'licitacao_id')
            ->where('classificacao', 1);
            // ->where('habilitada', 1); // descomente se for sua regra
    }

    public function links()
    {
        return $this->hasMany(LicitacaoLink::class)->orderBy('ordem');
    }
}
