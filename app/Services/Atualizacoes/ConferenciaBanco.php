<?php

namespace App\Services\Atualizacoes;

use App\Models\Atualizacoes\AtualizacaoBanco;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Confere no banco em uso se cada mudanca registrada ja foi aplicada:
 * tabela nova existe? as colunas novas existem? o indice existe?
 * Alteracao e dados o SGD nao tem como conferir: valem pela marcacao "aplicado em".
 */
class ConferenciaBanco
{
    public const ESTADOS = [
        'aplicado' => ['rotulo' => 'Aplicado', 'cor' => 'verde', 'icone' => 'ri-checkbox-circle-line'],
        'parcial' => ['rotulo' => 'Falta uma parte', 'cor' => 'laranja', 'icone' => 'ri-error-warning-line'],
        'falta' => ['rotulo' => 'Falta aplicar', 'cor' => 'vermelho', 'icone' => 'ri-close-circle-line'],
        'manual' => ['rotulo' => 'Conferir à mão', 'cor' => 'cinza', 'icone' => 'ri-hand-coin-line'],
        'erro' => ['rotulo' => 'Não conferido', 'cor' => 'cinza', 'icone' => 'ri-question-line'],
    ];

    /** @var array<string, bool> */
    private array $tabelas = [];

    /** @var array<string, array<int, string>> */
    private array $colunas = [];

    /** @var array<string, array<int, string>> */
    private array $indices = [];

    /**
     * @return array{estado: string, texto: string, faltando: array<int, string>}
     */
    public function conferir(AtualizacaoBanco $b): array
    {
        try {
            return match ($b->acao) {
                'tabela_nova' => $this->tabelaNova($b),
                'colunas_novas' => $this->itens($b, fn (string $t) => $this->colunasDe($t), 'coluna', 'colunas'),
                'indice' => $this->itens($b, fn (string $t) => $this->indicesDe($t), 'índice', 'índices'),
                default => $this->manual($b),
            };
        } catch (Throwable $e) {
            return ['estado' => 'erro', 'texto' => 'Não deu para conferir: ' . Str::limit($e->getMessage(), 140), 'faltando' => []];
        }
    }

    /** Quantas mudancas ainda faltam aplicar neste banco (falta ou parcial). */
    public function pendentes(iterable $linhas): int
    {
        $n = 0;
        foreach ($linhas as $b) {
            if (in_array($this->conferir($b)['estado'], ['falta', 'parcial'], true)) {
                $n++;
            }
        }

        return $n;
    }

    private function tabelaNova(AtualizacaoBanco $b): array
    {
        $tabela = trim((string) $b->tabela);
        if ($tabela === '') {
            return $this->manual($b);
        }

        return $this->existeTabela($tabela)
            ? ['estado' => 'aplicado', 'texto' => 'A tabela existe neste banco.', 'faltando' => []]
            : ['estado' => 'falta', 'texto' => 'A tabela ainda não existe neste banco.' . $this->dicaSql($b), 'faltando' => [$tabela]];
    }

    private function itens(AtualizacaoBanco $b, callable $existentes, string $um, string $varios): array
    {
        $tabela = trim((string) $b->tabela);
        $itens = $b->listaItens();
        if ($tabela === '' || !$itens) {
            return $this->manual($b);
        }
        if (!$this->existeTabela($tabela)) {
            return ['estado' => 'falta', 'texto' => 'A tabela ' . $tabela . ' não existe neste banco.' . $this->dicaSql($b), 'faltando' => $itens];
        }

        $tem = $existentes($tabela);
        $faltando = array_values(array_filter($itens, fn ($i) => !in_array(Str::lower($i), $tem, true)));

        if (!$faltando) {
            return ['estado' => 'aplicado', 'texto' => count($itens) === 1 ? 'Existe neste banco.' : 'Todas as ' . count($itens) . ' existem neste banco.', 'faltando' => []];
        }
        if (count($faltando) === count($itens)) {
            return ['estado' => 'falta', 'texto' => 'Nenhuma existe neste banco ainda.' . $this->dicaSql($b), 'faltando' => $faltando];
        }

        return [
            'estado' => 'parcial',
            'texto' => 'Falta' . (count($faltando) > 1 ? 'm' : '') . ' ' . count($faltando) . ' ' . (count($faltando) > 1 ? $varios : $um) . ': ' . implode(', ', $faltando) . '.' . $this->dicaSql($b),
            'faltando' => $faltando,
        ];
    }

    private function manual(AtualizacaoBanco $b): array
    {
        return $b->aplicado_em
            ? ['estado' => 'aplicado', 'texto' => 'Marcado como aplicado em ' . $b->aplicado_em->format('d/m/Y') . '.', 'faltando' => []]
            : ['estado' => 'manual', 'texto' => 'O SGD não consegue conferir esta mudança sozinho. Marque quando aplicar.', 'faltando' => []];
    }

    private function dicaSql(AtualizacaoBanco $b): string
    {
        return $b->arquivo_sql ? ' Rode o ' . basename($b->arquivo_sql) . '.' : '';
    }

    private function existeTabela(string $tabela): bool
    {
        return $this->tabelas[$tabela] ??= Schema::hasTable($tabela);
    }

    private function colunasDe(string $tabela): array
    {
        return $this->colunas[$tabela] ??= array_map(fn ($c) => Str::lower($c), Schema::getColumnListing($tabela));
    }

    private function indicesDe(string $tabela): array
    {
        return $this->indices[$tabela] ??= array_map(fn ($i) => Str::lower($i['name'] ?? ''), Schema::getIndexes($tabela));
    }
}
