<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Endereco extends Model
{
    use HasFactory;

    protected $table = 'enderecos';

    protected $fillable = [
        'projeto_id',
        'obra_id',
        'descricao',
        'logradouro',
        'numero',
        'bairro',
        'cidade',
        'uf',
        'cep',
        'complemento',
        'latitude',
        'longitude',
        'sistema_coordenadas',
        'principal',
    ];

    protected $casts = [
        'principal' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    /** 🔗 Relações */
    public function projeto()
    {
        return $this->belongsTo(Projeto::class, 'projeto_id');
    }
}
