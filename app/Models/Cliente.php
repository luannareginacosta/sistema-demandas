<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    use HasFactory;

    protected $fillable = ['nome', 'codigo', 'status', 'logo'];

    public function usuarios()
    {
        return $this->belongsToMany(User::class, 'cliente_user')
            ->withPivot('permissao')
            ->withTimestamps();
    }

    public function isAtivo(): bool
    {
        return $this->status === 'ativo';
    }
}
