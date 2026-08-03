<?php

namespace App\Models;

use App\Traits\BelongsToCliente;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setor extends Model
{
    use HasFactory, BelongsToCliente;
    protected $table = 'setores';

    /**
     * Campos que podem ser preenchidos via create() ou update()
     */
    protected $fillable = [
        'nome',
        'sigla',
        'descricao',
        'ativo',
        'cliente_id',
    ];

    /**
     * Relação: um setor pode ter vários usuários
     */
    public function users()
    {
        return $this->hasMany(User::class, 'setor_id');
    }

    public function secretaria(){
    return $this->belongsTo(Secretaria::class);
}
}
