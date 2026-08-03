<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Campos que podem ser preenchidos em massa.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'photo',
        'setor_id',
        'VTipoUser',       // C = cidadão, S = servidor, A = administrador
        'cpf',
        'cargo',
        'data_nascimento',
    ];

    /**
     * Campos ocultos na serialização.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casts automáticos de tipo.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'data_nascimento' => 'date',
        ];
    }

    /**
     * Relação: um usuário pertence a um setor.
     */
    public function setor()
    {
        return $this->belongsTo(Setor::class, 'setor_id');
    }

    public function clientes()
    {
        return $this->belongsToMany(Cliente::class, 'cliente_user')
            ->withPivot('permissao')
            ->withTimestamps();
    }

    public function clienteAtivo(): ?Cliente
    {
        $clienteId = session('cliente_id');

        return $clienteId ? $this->clientes()->whereKey($clienteId)->first() : null;
    }

    public function hasPermissao(string $permissao): bool
    {
        return $this->clienteAtivo()?->pivot?->permissao === $permissao;
    }

    public function isAdmin(): bool
    {
        return $this->hasPermissao('admin');
    }

    public function isMaster(): bool
    {
        return in_array(strtolower($this->email), config('access.master_emails', []), true);
    }
}
