<?php

namespace App\Models\Atualizacoes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mudanca no banco de dados de um registro do Controle de atualizacoes.
 * Tabela nova, colunas novas e indice o SGD confere sozinho (App\Services\Atualizacoes\ConferenciaBanco);
 * alteracao e dados sao marcados a mao (aplicado_em).
 */
class AtualizacaoBanco extends Model
{
    public const ACOES = [
        'tabela_nova' => ['rotulo' => 'Tabela nova', 'icone' => 'ri-table-line', 'confere' => true],
        'colunas_novas' => ['rotulo' => 'Colunas novas', 'icone' => 'ri-layout-column-line', 'confere' => true],
        'indice' => ['rotulo' => 'Índice', 'icone' => 'ri-sort-asc', 'confere' => true],
        'alteracao' => ['rotulo' => 'Alteração', 'icone' => 'ri-edit-box-line', 'confere' => false],
        'dados' => ['rotulo' => 'Dados', 'icone' => 'ri-database-2-line', 'confere' => false],
    ];

    protected $table = 'sgd_atualizacao_banco';

    protected $fillable = ['atualizacao_id', 'acao', 'tabela', 'itens', 'descricao', 'arquivo_sql', 'aplicado_em'];

    protected function casts(): array
    {
        return ['aplicado_em' => 'date'];
    }

    public function atualizacao(): BelongsTo
    {
        return $this->belongsTo(Atualizacao::class, 'atualizacao_id');
    }

    public function rotuloAcao(): string
    {
        return self::ACOES[$this->acao]['rotulo'] ?? $this->acao;
    }

    /** O SGD consegue conferir sozinho no banco? */
    public function conferivel(): bool
    {
        return (bool) (self::ACOES[$this->acao]['confere'] ?? false);
    }

    /** Colunas ou indices, um por item. */
    public function listaItens(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', (string) $this->itens)), fn ($i) => $i !== ''));
    }

    /** Quantas colunas tem a linha (para a contagem): colunas novas contam uma a uma. */
    public function quantidadeColunas(): int
    {
        return $this->acao === 'colunas_novas' ? count($this->listaItens()) : 0;
    }
}
