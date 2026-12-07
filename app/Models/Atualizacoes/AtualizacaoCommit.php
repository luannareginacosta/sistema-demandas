<?php

namespace App\Models\Atualizacoes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Commit do Git ligado a um registro do Controle de atualizacoes.
 * atualizacao_id vazio = commit ja visto que ficou de fora (registro excluido): nao volta no "Buscar no Git".
 */
class AtualizacaoCommit extends Model
{
    protected $table = 'sgd_atualizacao_commits';

    protected $fillable = ['atualizacao_id', 'hash', 'autor', 'feito_em', 'mensagem'];

    protected function casts(): array
    {
        return ['feito_em' => 'datetime'];
    }

    public function atualizacao(): BelongsTo
    {
        return $this->belongsTo(Atualizacao::class, 'atualizacao_id');
    }

    public function curto(): string
    {
        return substr((string) $this->hash, 0, 7);
    }

    /** Link do commit no GitHub do SGD. */
    public function link(): string
    {
        return 'https://github.com/luannareginacosta/sistema-faturas/commit/' . $this->hash;
    }
}
