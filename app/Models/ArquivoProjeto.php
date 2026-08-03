<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArquivoProjeto extends Model
{
       protected $table = 'arquivos_projetos';

    protected $fillable = [
         'projeto_id',
        'nome',
        'descricao',
        'tag',
        'mime',
        'caminho',
        'tamanho',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function projeto()
    {
        return $this->belongsTo(Projeto::class);
    }

    // Helper opcional: URL pública
    public function getUrlAttribute(): string
    {
        return asset('storage/'.$this->caminho);
    }

}
