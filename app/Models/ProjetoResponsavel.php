<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjetoResponsavel extends Model
{
  protected $table = 'projeto_responsavel';

    protected $fillable = [
        'projeto_id',
        'agente_id',
        'tipo_responsabilidade_id',
        'principal',
        'inicio',
        'fim',
        'observacao',
        'tipo_liberacao',
        'numero_liberacao'
    ];

    public function projeto()
    {
        return $this->belongsTo(Projeto::class);
    }

    public function agente()
    {
        return $this->belongsTo(Agente::class);
    }
public function tipoResponsabilidade()
{
    return $this->belongsTo(TipoResponsabilidade::class, 'tipo_responsabilidade_id');
}
    protected $casts = [
    'principal' => 'boolean',
    'inicio'    => 'datetime',
    'fim'       => 'datetime',
];
}