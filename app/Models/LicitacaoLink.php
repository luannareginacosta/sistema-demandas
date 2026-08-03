<?php
// app/Models/LicitacaoLink.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicitacaoLink extends Model
{
    protected $table = 'licitacao_links';

    protected $fillable = [
        'licitacao_id',
        'convenio_id',
        'descricao',
        'url',
        'ordem',
    ];

    /** 🔗 Relações */
    public function licitacao()
    {
        return $this->belongsTo(Licitacao::class);
    }

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    /** Escopo auxiliar */
    public function scopeDoConvenio($query, $convenioId)
    {
        return $query->where('convenio_id', $convenioId);
    }

    public function scopeDaLicitacao($query, $licitacaoId)
    {
        return $query->where('licitacao_id', $licitacaoId);
    }
}
