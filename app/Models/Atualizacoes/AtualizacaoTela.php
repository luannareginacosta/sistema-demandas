<?php

namespace App\Models\Atualizacoes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tela de um registro do Controle de atualizacoes.
 * Criada do zero: so a tela que nao existia (cada uma conta uma vez, mesmo com abas ou tipos).
 * Algo novo na tela: entrou uma coisa nova numa tela que ja existia (filtro, secao, botao...).
 * Ajuste: mudou o que ja existia numa tela nova (criada no controle) ou velha.
 * feito_em: dia e hora em que a tela ficou pronta (vazio = a do primeiro commit do registro).
 */
class AtualizacaoTela extends Model
{
    use ItemDoControle;

    public const CRIADO = 'nova';

    public const TIPOS = [
        'nova' => ['rotulo' => 'Criada do zero', 'cor' => 'azul'],
        'implementacao' => ['rotulo' => 'Algo novo na tela', 'cor' => 'ciano'],
        'ajuste' => ['rotulo' => 'Ajuste', 'cor' => 'laranja'],
    ];

    protected $table = 'sgd_atualizacao_telas';

    protected $fillable = ['atualizacao_id', 'nome', 'endereco', 'arquivo', 'tipo', 'feito_em'];

    protected function casts(): array
    {
        return ['feito_em' => 'datetime'];
    }

    public function atualizacao(): BelongsTo
    {
        return $this->belongsTo(Atualizacao::class, 'atualizacao_id');
    }

    public function rotuloTipo(): string
    {
        return self::TIPOS[$this->tipo]['rotulo'] ?? $this->tipo;
    }

    /** Para o que mudou numa tela que ja existia: "em tela nova, criada em 05/11/2026" ou "em tela velha". */
    public function onde(array $criadas): ?string
    {
        if ($this->tipo === self::CRIADO) {
            return null;
        }
        $data = $this->criadoEm($criadas);

        return $data ? 'em tela nova, criada em ' . Carbon::parse($data)->format('d/m/Y') : 'em tela velha, que já existia';
    }

    /** Endereco que da para abrir (sem parametro como {id}). */
    public function link(): ?string
    {
        return $this->endereco && !str_contains($this->endereco, '{') ? url($this->endereco) : null;
    }
}
