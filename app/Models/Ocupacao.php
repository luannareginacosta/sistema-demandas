<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Ocupacao extends Model
{
    use HasFactory;

    // Nome da tabela (não é obrigatório se o Laravel já inferir "ocupacoes")
    protected $table = 'ocupacoes';

    // Campos que podem ser preenchidos em massa
    protected $fillable = [
        'nome',
        'descricao',
        'status',
    ];

    /**
     * Relacionamento: uma ocupação pode ter vários agentes
     */
    public function agentes()
    {
        return $this->hasMany(Agente::class, 'id_ocupacao');
    }
}
