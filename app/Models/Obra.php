<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Obra extends Model
{
    use HasFactory;

    protected $table = 'obras';

    protected $fillable = [
        'projeto_id',
        'numero_os',        // opcional
        'descricao',
        'situacao',         // ex: planejada, em_execucao, concluida
        'data_inicio',
        'data_fim',
        'valor_previsto',
        'valor_executado',
        'observacao',
    ];

    protected $casts = [
        'data_inicio' => 'date',
        'data_fim'    => 'date',
        'valor_previsto'   => 'decimal:2',
        'valor_executado'  => 'decimal:2',
    ];

    public function projeto()
    {
        return $this->belongsTo(Projeto::class, 'projeto_id', 'id');
    }

    public function tipoObra()
{
    // Relação: uma Obra pertence a um Tipo de Obra
    return $this->belongsTo(\App\Models\TipoObra::class, 'tipo_obra_id', 'id');
}

public function fiscal()
{
    // Relação: uma Obra tem um fiscal (Agente)
    return $this->belongsTo(\App\Models\Agente::class, 'fiscal_id', 'id');
}

public function fonteRecurso()
{
    // Relação: uma Obra pertence a uma Fonte de Recurso
    return $this->belongsTo(\App\Models\FonteRecurso::class, 'fonte_recurso_id', 'id');
}

public function enderecoPrincipal()
{
    // Relação: uma Obra tem um endereço principal
    return $this->hasOne(\App\Models\Endereco::class, 'obra_id', 'id')->where('principal', 1);
}
public function enderecos()
{
    return $this->hasMany(\App\Models\Endereco::class, 'obra_id', 'id');
}

}
