<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory; // opcional se usar factories

class TipoResponsabilidade extends Model
{
    use HasFactory;

    protected $table = 'tipos_responsabilidade';

    public $timestamps = true;

    protected $fillable = [
        'descricao',
        'ativo',
    ];

    protected $casts = [
        'ativo'       => 'boolean',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
    ];

    // Relacionamentos
    public function projetosResponsaveis()
    {
        return $this->hasMany(ProjetoResponsavel::class, 'tipo_responsabilidade_id');
    }

    // Scopes
    public function scopeAtivos($query)
    {
        return $query->where('ativo', true);
    }
}
