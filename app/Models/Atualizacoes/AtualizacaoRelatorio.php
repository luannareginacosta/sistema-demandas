<?php

namespace App\Models\Atualizacoes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Relatorio de um registro do Controle de atualizacoes: uma linha por tela onde o relatorio
 * aparece (o mesmo relatorio em 5 telas sao 5 linhas, e conta 5). O arquivo diz qual e o
 * relatorio: as linhas com o mesmo arquivo sao o mesmo relatorio. PDF e Excel sao arquivos
 * diferentes.
 * Criado do zero: relatorio que nao existia. Algo novo no relatorio: entrou uma parte nova num
 * relatorio que ja existia. Ajuste: mudou o que ja existia num relatorio novo ou velho.
 * feito_em: dia e hora em que ficou pronto naquela tela (vazio = a do primeiro commit do registro).
 */
class AtualizacaoRelatorio extends Model
{
    use ItemDoControle;

    public const CRIADO = 'novo';

    public const FORMATOS = [
        'pdf' => 'PDF',
        'impressao' => 'Impressão',
        'excel' => 'Excel',
        'outro' => 'Outro',
    ];

    public const TIPOS = [
        'novo' => ['rotulo' => 'Criado do zero', 'cor' => 'azul'],
        'implementacao' => ['rotulo' => 'Algo novo no relatório', 'cor' => 'ciano'],
        'ajuste' => ['rotulo' => 'Ajuste', 'cor' => 'laranja'],
    ];

    protected $table = 'sgd_atualizacao_relatorios';

    protected $fillable = ['atualizacao_id', 'nome', 'arquivo', 'tela', 'endereco', 'formato', 'tipo', 'feito_em'];

    protected function casts(): array
    {
        return ['feito_em' => 'datetime'];
    }

    public function atualizacao(): BelongsTo
    {
        return $this->belongsTo(Atualizacao::class, 'atualizacao_id');
    }

    public function rotuloFormato(): string
    {
        return self::FORMATOS[$this->formato] ?? $this->formato;
    }

    public function rotuloTipo(): string
    {
        return self::TIPOS[$this->tipo]['rotulo'] ?? $this->tipo;
    }

    /** O relatorio numa tela: a mesma linha nao repete no mesmo registro. */
    public function chaveDaTela(): string
    {
        return $this->chave() . '|' . Str::lower(Str::ascii(trim((string) $this->tela)));
    }

    /** Para o que mudou num relatorio que ja existia: "em relatório novo, criado em 18/11/2026" ou "em relatório velho". */
    public function onde(array $criados): ?string
    {
        if ($this->tipo === self::CRIADO) {
            return null;
        }
        $data = $this->criadoEm($criados);

        return $data ? 'em relatório novo, criado em ' . Carbon::parse($data)->format('d/m/Y') : 'em relatório velho, que já existia';
    }

    public function link(): ?string
    {
        return $this->endereco && !str_contains($this->endereco, '{') ? url($this->endereco) : null;
    }
}
