<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TipoObra extends Model
{
   use HasFactory;

    protected $table = 'tipos_obra';

    protected $fillable = [
        'nome',
        'descricao',
    ];

    /** 🔗 Relações */
    public function obras()
    {
        return $this->hasMany(Obra::class, 'tipo_obra_id');
    }
}
