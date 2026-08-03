<?php

// app/Models/Categoria.php
namespace App\Models;

use App\Traits\BelongsToCliente;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Categoria extends Model
{
    use HasFactory, BelongsToCliente;

    protected $table = 'categorias';
    protected $fillable = ['descricao', 'cliente_id'];

    public function demandas()
    {
        return $this->hasMany(Demanda::class, 'categoria_id');
    }
}
