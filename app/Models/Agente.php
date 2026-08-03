<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Agente extends Model
{
     use HasFactory;

    // Nome da tabela
    protected $table = 'agentes';

    // Campos que podem ser preenchidos em massa
    protected $fillable = [
        'tipo',
        'categoria',
        'nome',
        'cpf',
        'cnpj',
        'matricula',
        'id_ocupacao',
        'email',
        'telefone',
        'endereco',
        'obs',
        'data_inicio',
        'data_fim',
        'status',
    ];

    /**
     * Relacionamento: cada agente pertence a uma ocupação (opcional)
     */
    public function ocupacao()
    {
        return $this->belongsTo(Ocupacao::class, 'id_ocupacao');
    }

    // /**
    //  * Exemplo: um agente pode ser responsável por vários projetos
    //  */
    // public function projetosResponsavel()
    // {
    //     return $this->hasMany(Projeto::class, 'responsavel_id');
    // }

    // /**
    //  * Exemplo: um agente pode ser fiscal de vários projetos
    //  */
    // public function projetosFiscal()
    // {
    //     return $this->hasMany(Projeto::class, 'fiscal_id');
    // }

    // /**
    //  * Exemplo: um agente pode ser empresa contratada em projetos
    //  */
    // public function projetosContratada()
    // {
    //     return $this->hasMany(Projeto::class, 'contratada_id');
    // }

     public function projetos()
    {
        return $this->belongsToMany(Projeto::class, 'projeto_responsavel')
            ->withPivot(['papel', 'principal', 'inicio', 'fim', 'observacao'])
            ->withTimestamps();
    }


    /** RELACIONAMENTOS **/
    public function contratosComoEmpresa()
    {
        return $this->hasMany(Contrato::class, 'empresa_id');
    }

    /** ESCOPOS **/
    public function scopeEmpresas($q)
    {
        return $q->where('tipo', 'empresa');
    }
}
