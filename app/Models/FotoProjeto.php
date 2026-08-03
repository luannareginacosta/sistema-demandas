<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class FotoProjeto extends Model
{
    protected $table = 'fotos_projetos';

    protected $fillable = [
        'projeto_id',
        'caminho',
        'legenda',
        'meta',
        'tag',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    // Para incluir automaticamente "url" nas respostas JSON/Array
    protected $appends = ['url'];

    public function projeto()
    {
        return $this->belongsTo(Projeto::class);
    }

    // URL pública do arquivo
    public function getUrlAttribute(): string
    {
        return $this->caminho ? asset('storage/'.$this->caminho) : '';
    }

    // Normaliza tag (trim + lower) ao atribuir
    public function setTagAttribute($value): void
    {
        $this->attributes['tag'] = is_null($value)
            ? null
            : mb_strtolower(trim($value), 'UTF-8');
    }

    // Scopes úteis
    public function scopeDoProjeto($query, int $projetoId)
    {
        return $query->where('projeto_id', $projetoId);
    }

    public function scopeTag($query, ?string $tag)
    {
        return $tag ? $query->where('tag', mb_strtolower(trim($tag), 'UTF-8')) : $query;
    }

    public function scopeBuscar($query, ?string $q)
    {
        if (!$q) return $query;
        $q = trim($q);
        return $query->where(function ($w) use ($q) {
            $w->where('legenda', 'like', "%{$q}%")
              ->orWhere('tag', 'like', "%{$q}%");
        });
    }

    // Remove o arquivo físico ao deletar o registro
    protected static function booted()
    {
        static::deleting(function (self $foto) {
            if ($foto->caminho && Storage::disk('public')->exists($foto->caminho)) {
                Storage::disk('public')->delete($foto->caminho);
            }
        });
    }
}
