<?php

namespace App\Models;

use App\Traits\BelongsToCliente;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Solicitante extends Model
{
    use HasFactory, BelongsToCliente;

    protected $table = 'solicitantes';

    protected $fillable = [
        'nome',
        'apelido',
        'telefone',
        'endereco',
        'cpf',
        'data_nascimento',
        'cliente_id',
    ];
}
