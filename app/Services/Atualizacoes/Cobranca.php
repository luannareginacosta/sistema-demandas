<?php

namespace App\Services\Atualizacoes;

use App\Models\Atualizacoes\Atualizacao;
use App\Models\Atualizacoes\AtualizacaoBanco;
use App\Models\Atualizacoes\AtualizacaoNegociado;
use App\Models\Atualizacoes\AtualizacaoPeriodo;
use App\Models\Atualizacoes\AtualizacaoPreco;
use App\Models\Atualizacoes\AtualizacaoRelatorio;
use App\Models\Atualizacoes\AtualizacaoTela;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cobranca do Controle de atualizacoes: quanto vale o que subiu no SGD, do dia 15 ao dia 15.
 *
 * Precos (editaveis na tela de Cobranca; ficam em sgd_atualizacao_precos):
 * - Modulo grande: cada tela nova de um registro do tipo modulo.
 * - Tela nova ou implementacao: cada tela nova fora de modulo, e cada "algo novo" numa tela ou num
 *   relatorio que ja existia (contado por quantidade).
 * - Relatorio novo: por tela onde aparece (o mesmo relatorio em 5 telas conta 5).
 * - API: cada tabela nova no banco.
 * - Pequeno ajuste ou erro corrigido: cada registro de ajuste ou erro. Ajuste no banco (coluna,
 *   indice, dados) tambem e ajuste: num modulo ou implementacao, soma um ajuste.
 *
 * So entra o que esta No ar; o que ainda nao subiu aparece a parte e entra quando subir. O periodo
 * fechado (pago) guarda o total, a data do pagamento e as linhas com os precos da epoca, e os
 * registros dele nao entram de novo. Registro antigo que ainda nao foi pago (cadastrado depois,
 * ou que so subiu agora) entra no primeiro periodo aberto.
 */
class Cobranca
{
    public const CATEGORIAS = [
        'modulo' => [
            'rotulo' => 'Módulo grande', 'preco' => 'por tela', 'unidade' => ['tela', 'telas'],
            'secao' => 'Módulo grande', 'icone' => 'ri-stack-line', 'cor' => 'roxo', 'padrao' => 100,
            'ajuda' => 'Cada tela nova de um módulo grande (área nova do sistema).',
        ],
        'tela' => [
            'rotulo' => 'Tela nova ou implementação', 'preco' => 'cada', 'unidade' => null,
            'secao' => 'Telas novas e algo novo em tela', 'icone' => 'ri-window-line', 'cor' => 'azul', 'padrao' => 25,
            'ajuda' => 'Cada tela nova (fora de módulo) e cada coisa nova numa tela ou num relatório que já existia.',
        ],
        'relatorio' => [
            'rotulo' => 'Relatório novo', 'preco' => 'por tela onde aparece', 'unidade' => ['tela', 'telas'],
            'secao' => 'Relatórios novos', 'icone' => 'ri-file-chart-line', 'cor' => 'verde', 'padrao' => 50,
            'ajuda' => 'Conta uma vez em cada tela onde o relatório aparece: o mesmo relatório em 5 telas conta 5.',
        ],
        'api' => [
            'rotulo' => 'API: tabela nova no banco', 'preco' => 'por tabela', 'unidade' => ['tabela', 'tabelas'],
            'secao' => 'API: tabelas novas no banco', 'icone' => 'ri-database-2-line', 'cor' => 'ciano', 'padrao' => 25,
            'ajuda' => 'Cada tabela nova criada no banco do SGD.',
        ],
        'ajuste' => [
            'rotulo' => 'Pequeno ajuste ou erro corrigido', 'preco' => 'cada', 'unidade' => null,
            'secao' => 'Pequenos ajustes e erros corrigidos', 'icone' => 'ri-tools-line', 'cor' => 'laranja', 'padrao' => 5,
            'ajuda' => 'Cada ajuste ou erro corrigido. Ajuste no banco (coluna, índice, dados) também é ajuste.',
        ],
    ];

    /** Primeiro dia da cobranca pelo sistema, quando ainda nao ha periodo fechado. */
    public const INICIO = '2026-12-07';

    /** Dia do mes em que o periodo fecha (do dia 15 ao dia 15). */
    public const DIA = 15;

    /** Preco de cada categoria: o da tela de Cobranca ou, sem ele, o de partida. */
    public function precos(): array
    {
        $precos = array_map(fn (array $c) => (float) $c['padrao'], self::CATEGORIAS);
        foreach (AtualizacaoPreco::query()->get() as $p) {
            if (array_key_exists($p->chave, $precos)) {
                $precos[$p->chave] = (float) $p->valor;
            }
        }

        return $precos;
    }

    public function salvarPrecos(array $valores): void
    {
        foreach (array_keys(self::CATEGORIAS) as $chave) {
            if (array_key_exists($chave, $valores) && $valores[$chave] !== null && $valores[$chave] !== '') {
                AtualizacaoPreco::updateOrCreate(['chave' => $chave], ['valor' => round((float) $valores[$chave], 2)]);
            }
        }
    }

    /**
     * Periodos para escolher: os abertos (o primeiro e o que fecha antes) e os ja pagos, do mais
     * novo para o mais antigo. Cada um: chave (para o endereco), inicio, fim, fechado (o periodo
     * pago, ou null), primeiro (o primeiro aberto, o unico que pode ser fechado) e rotulo.
     *
     * @return Collection<int, array>
     */
    public function periodos(?Carbon $hoje = null): Collection
    {
        $hoje = ($hoje ?? now())->copy()->startOfDay();
        $fechados = AtualizacaoPeriodo::query()->orderByDesc('fim')->orderByDesc('id')->get();
        $inicio = $fechados->isNotEmpty() ? $fechados->first()->fim->copy()->addDay() : Carbon::parse(self::INICIO);

        // Os abertos vao ate hoje (ou ate o registro mais novo que ainda nao foi pago)
        $maisNovo = Atualizacao::query()->whereNull('periodo_id')->max('feito_em');
        $limite = $maisNovo && Carbon::parse($maisNovo)->gt($hoje) ? Carbon::parse($maisNovo)->startOfDay() : $hoje;

        $abertos = [];
        do {
            $fim = $this->fechamento($inicio);
            $abertos[] = [
                'chave' => $fim->toDateString(),
                'inicio' => $inicio->copy(),
                'fim' => $fim,
                'fechado' => null,
                'primeiro' => $abertos === [],
                'rotulo' => $this->rotulo($inicio, $fim),
            ];
            $inicio = $fim->copy()->addDay();
        } while ($inicio->lte($limite));

        $pagos = $fechados->map(fn (AtualizacaoPeriodo $p) => [
            'chave' => 'p' . $p->id,
            'inicio' => $p->inicio,
            'fim' => $p->fim,
            'fechado' => $p,
            'primeiro' => false,
            'rotulo' => $p->rotulo(),
        ]);

        return collect(array_reverse($abertos))->concat($pagos)->values();
    }

    /** O periodo pela chave do endereco; sem chave (ou chave que nao existe), o primeiro aberto. */
    public function periodo(?string $chave, ?Carbon $hoje = null): array
    {
        $periodos = $this->periodos($hoje);

        return $periodos->firstWhere('chave', $chave) ?? $periodos->firstWhere('primeiro', true);
    }

    /** Dia em que fecha o periodo que comeca em $inicio: o proximo dia 15 (no dia 15, o do mes seguinte). */
    public function fechamento(Carbon $inicio): Carbon
    {
        $fim = $inicio->copy()->startOfDay()->day(self::DIA);

        return $inicio->day >= self::DIA ? $fim->addMonthNoOverflow() : $fim;
    }

    /**
     * A cobranca de um periodo.
     *
     * @return array{linhas: array, resumo: array, total: float, quantidade: int, precos: array,
     *               registros: Collection, naoSubiu: Collection, semValor: Collection, conferir: Collection,
     *               incluidos: array<int, int>}
     */
    public function montar(array $periodo): array
    {
        $pago = $periodo['fechado'];
        $relacoes = ['telas', 'relatorios', 'banco', 'commits'];

        if ($pago) {
            $precos = ($pago->precos ?: []) + $this->precos();
            $registros = $pago->registros()->with($relacoes)->orderBy('feito_em')->orderBy('id')->get();
            $linhas = array_map(fn (array $l) => $this->completarLinha($l), $pago->itens ?? []);
            $naoSubiu = $semValor = $conferir = collect();
        } else {
            $precos = $this->precos();
            $registros = $this->registrosAbertos($periodo)->load($relacoes);
            $noAr = $registros->where('situacao', 'no_ar')->values();
            $linhas = [];
            $semValor = collect();
            foreach ($noAr as $r) {
                $doRegistro = $this->linhasDoRegistro($r, $precos);
                $doRegistro ? array_push($linhas, ...$doRegistro) : $semValor->push($r);
            }
            // Ainda nao subiu: nao entra no total; mostra quanto vai valer quando subir
            $naoSubiu = $registros->where('situacao', '!=', 'no_ar')->values()->map(function (Atualizacao $r) use ($precos) {
                $doRegistro = $this->linhasDoRegistro($r, $precos);

                return ['registro' => $r, 'linhas' => $doRegistro, 'valor' => round(array_sum(array_column($doRegistro, 'valor')), 2)];
            });
            $conferir = $noAr->where('conferido', false)->values();
            $linhas = $this->aplicarNegociados($linhas);
        }

        usort($linhas, fn (array $a, array $b) => [$a['quando'][0] ?? '', $a['registro_id']] <=> [$b['quando'][0] ?? '', $b['registro_id']]);

        $resumo = [];
        foreach (self::CATEGORIAS as $chave => $c) {
            $daqui = array_values(array_filter($linhas, fn (array $l) => $l['categoria'] === $chave));
            $resumo[$chave] = [
                'quantidade' => array_sum(array_column($daqui, 'quantidade')),
                'preco' => (float) ($precos[$chave] ?? $c['padrao']),
                'valor' => round(array_sum(array_column($daqui, 'valor')), 2),
                'cobrado' => round(array_sum(array_column($daqui, 'cobrado')), 2),
                'desconto' => round(array_sum(array_column($daqui, 'desconto')), 2),
                'linhas' => $daqui,
            ];
        }

        return [
            'linhas' => $linhas,
            'resumo' => $resumo,
            // Total: o que vai ser cobrado (com a negociacao). Tabela: pelos precos, sem negociacao.
            'total' => round(array_sum(array_column($linhas, 'cobrado')), 2),
            'tabela' => round(array_sum(array_column($linhas, 'valor')), 2),
            'descontos' => round(array_sum(array_column($linhas, 'desconto')), 2),
            'negociados' => count(array_filter($linhas, fn (array $l) => $l['negociado'] !== null)),
            // Pago no dia: itens pagos a parte; o que falta receber no fechamento e o total menos eles
            'pagoNoDia' => round(array_sum(array_map(fn (array $l) => $l['pago_dia'] ? $l['cobrado'] : 0, $linhas)), 2),
            'pagosNoDia' => count(array_filter($linhas, fn (array $l) => (bool) $l['pago_dia'])),
            'aReceber' => round(array_sum(array_map(fn (array $l) => $l['pago_dia'] ? 0 : $l['cobrado'], $linhas)), 2),
            'quantidade' => count($linhas),
            'precos' => $precos,
            'registros' => $registros,
            'naoSubiu' => $naoSubiu,
            'semValor' => $semValor,
            'conferir' => $conferir,
            'incluidos' => $pago ? [] : $registros->where('situacao', 'no_ar')->pluck('id')->all(),
        ];
    }

    /**
     * Registros ainda nao pagos que caem no periodo aberto. O primeiro aberto leva tambem os mais
     * antigos que ainda nao foram pagos (cadastrados depois do fechamento, ou que so subiram agora).
     */
    public function registrosAbertos(array $periodo): Collection
    {
        $query = Atualizacao::query()->whereNull('periodo_id')->where('feito_em', '<=', $periodo['fim']->toDateString());
        if (!$periodo['primeiro']) {
            $query->where('feito_em', '>=', $periodo['inicio']->toDateString());
        }

        return $query->orderBy('feito_em')->orderBy('id')->get();
    }

    /**
     * Linhas da cobranca de um registro (com os precos informados). Cada linha: categoria, registro,
     * o que foi feito, onde aparece, quando (dias e horas dos commits), quantidade, preco e valor.
     */
    public function linhasDoRegistro(Atualizacao $r, array $precos): array
    {
        $commits = $r->commits->pluck('feito_em')->filter()->sort()->values();
        $primeiro = $commits->first();
        $dia = $r->feito_em->toDateString();
        $quando = fn ($momento) => [$momento ? $momento->format('Y-m-d H:i') : $dia];
        $doItem = fn ($item) => $quando($item->feito_em ?? $primeiro);
        $base = [
            'registro_id' => $r->id,
            'registro' => $r->titulo,
            'tipo' => $r->tipo,
            'situacao' => $r->situacao,
            'conferido' => (bool) $r->conferido,
            'rotulo' => null,
            'endereco' => null,
        ];
        $linha = fn (string $categoria, array $dados) => $dados + $base + [
            'categoria' => $categoria,
            'preco' => (float) $precos[$categoria],
            'valor' => round((float) $precos[$categoria] * $dados['quantidade'], 2),
        ];
        $linhas = [];

        // Telas novas: no modulo grande, cada uma e uma tela do modulo
        foreach ($r->telas->where('tipo', AtualizacaoTela::CRIADO) as $t) {
            $linhas[] = $linha($r->tipo === 'modulo' ? 'modulo' : 'tela', [
                'o_que' => ($r->tipo === 'modulo' ? 'Tela nova do módulo: ' : 'Tela nova: ') . $t->nome,
                'onde' => $t->endereco ?: '—',
                'endereco' => $t->link() ? $t->endereco : null,
                'quando' => $doItem($t),
                'quantidade' => 1,
            ]);
        }

        // Algo novo em telas ou relatorios que ja existiam: uma linha, contada por quantidade
        $novidades = $r->telas->where('tipo', 'implementacao')->map(fn (AtualizacaoTela $t) => [$t->nome, $t->feito_em])
            ->concat($r->relatorios->where('tipo', 'implementacao')->map(fn (AtualizacaoRelatorio $rel) => [
                $rel->nome . ($rel->tela ? ' · ' . $rel->tela : ''), $rel->feito_em,
            ]))->values();
        if ($novidades->isNotEmpty()) {
            $momentos = $novidades->pluck(1)->filter()->sort()->values();
            $linhas[] = $linha('tela', [
                'o_que' => $r->titulo,
                'onde' => self::lista($novidades->pluck(0)->all()),
                'quando' => $quando($momentos->first() ?? $primeiro),
                'quantidade' => $novidades->count(),
            ]);
        }

        // Relatorio novo: uma linha por tela onde aparece
        foreach ($r->relatorios->where('tipo', AtualizacaoRelatorio::CRIADO) as $rel) {
            $linhas[] = $linha('relatorio', [
                'o_que' => $rel->nome,
                'onde' => $rel->tela ?: '—',
                'endereco' => $rel->link() ? $rel->endereco : null,
                'quando' => $doItem($rel),
                'quantidade' => 1,
            ]);
        }

        // API: tabelas novas no banco
        $tabelas = $r->banco->where('acao', 'tabela_nova')->pluck('tabela')->filter()->values();
        if ($tabelas->isNotEmpty()) {
            $linhas[] = $linha('api', [
                'o_que' => $tabelas->count() === 1 ? 'Tabela nova: ' . $tabelas[0] : $tabelas->count() . ' tabelas novas: ' . self::lista($tabelas->all()),
                'onde' => 'Banco do SGD',
                'quando' => $quando($primeiro),
                'quantidade' => $tabelas->count(),
            ]);
        }

        // Pequeno ajuste ou erro corrigido: um por registro. Num modulo ou implementacao, o ajuste
        // no banco (coluna, indice, dados) soma um ajuste.
        $outrasNoBanco = $r->banco->filter(fn (AtualizacaoBanco $b) => $b->acao !== 'tabela_nova');
        if (in_array($r->tipo, ['ajuste', 'erro'], true)) {
            $onde = $r->telas->pluck('nome')->concat($r->relatorios->pluck('nome'))
                ->concat($r->banco->pluck('tabela')->filter()->map(fn ($t) => 'tabela ' . $t))
                ->unique()->values()->all();
            $linhas[] = $linha('ajuste', [
                'o_que' => $r->titulo,
                'onde' => $onde ? self::lista($onde) : '—',
                'quando' => $commits->isNotEmpty() ? $commits->map(fn ($c) => $c->format('Y-m-d H:i'))->all() : [$dia],
                'quantidade' => 1,
                'rotulo' => $r->tipo === 'erro' ? 'Erro corrigido' : 'Ajuste',
            ]);
        } elseif ($outrasNoBanco->isNotEmpty()) {
            $linhas[] = $linha('ajuste', [
                'o_que' => 'Ajuste no banco: ' . $r->titulo,
                'onde' => self::lista($outrasNoBanco->map(fn (AtualizacaoBanco $b) => $b->tabela ? 'tabela ' . $b->tabela : $b->rotuloAcao())->unique()->values()->all()),
                'quando' => $quando($primeiro),
                'quantidade' => 1,
                'rotulo' => 'Ajuste no banco',
            ]);
        }

        return $linhas;
    }

    /** Chave de um item da cobranca: registro, categoria, o que foi feito e onde aparece. */
    public static function chaveDaLinha(array $l): string
    {
        return sha1($l['registro_id'] . '|' . $l['categoria'] . '|' . $l['o_que'] . '|' . $l['onde']);
    }

    /** Linha com a chave e os campos da negociacao (linhas antigas, de antes da negociacao, cobram a tabela). */
    public function completarLinha(array $l, ?float $negociado = null, ?string $pagoDia = null): array
    {
        $l['chave'] = $l['chave'] ?? self::chaveDaLinha($l);
        if (!array_key_exists('negociado', $l)) {
            $l['negociado'] = $negociado;
        }
        if (!array_key_exists('pago_dia', $l)) {
            $l['pago_dia'] = $pagoDia;
        }
        $l['cobrado'] = round($l['negociado'] ?? $l['valor'], 2);
        $l['desconto'] = round($l['valor'] - $l['cobrado'], 2);

        return $l;
    }

    /** Coloca o valor negociado em cada item do periodo aberto. */
    public function aplicarNegociados(array $linhas): array
    {
        $chaves = array_map(fn (array $l) => self::chaveDaLinha($l), $linhas);
        $negociados = $chaves ? AtualizacaoNegociado::query()->whereIn('chave', $chaves)->get()->keyBy('chave') : collect();

        return array_map(function (array $l) use ($negociados) {
            $chave = self::chaveDaLinha($l);
            $n = $negociados->get($chave);

            return $this->completarLinha(
                $l + ['chave' => $chave],
                $n && $n->valor !== null ? (float) $n->valor : null,
                $n?->pago_dia?->toDateString()
            );
        }, $linhas);
    }

    /**
     * Salva a negociacao dos itens do periodo aberto. $valores: chave => valor (null = volta para a
     * tabela); $pagos: chave => true/false (pago no dia). Item marcado agora como pago ganha a data
     * de hoje; o que ja estava pago guarda a data. So mexe nos itens que estao no periodo.
     * Devolve [itens negociados, itens pagos no dia].
     */
    public function salvarNegociados(array $periodo, array $valores, array $pagos = [], ?int $userId = null): array
    {
        $linhas = collect($this->montar($periodo)['linhas'])->keyBy('chave');

        DB::transaction(function () use ($linhas, $valores, $pagos, $userId) {
            foreach (array_unique(array_merge(array_keys($valores), array_keys($pagos))) as $chave) {
                $linha = $linhas->get($chave);
                if (!$linha) {
                    continue;
                }
                $valor = array_key_exists($chave, $valores) ? $valores[$chave] : $linha['negociado'];
                $pago = array_key_exists($chave, $pagos) ? (bool) $pagos[$chave] : (bool) $linha['pago_dia'];
                if ($valor === null && !$pago) {
                    AtualizacaoNegociado::query()->where('chave', $chave)->delete();
                    continue;
                }
                AtualizacaoNegociado::query()->updateOrCreate(['chave' => $chave], [
                    'atualizacao_id' => $linha['registro_id'],
                    'valor' => $valor === null ? null : round((float) $valor, 2),
                    'pago_dia' => $pago ? ($linha['pago_dia'] ?: now()->toDateString()) : null,
                    'user_id' => $userId,
                ]);
            }
        });

        $salvos = AtualizacaoNegociado::query()->whereIn('chave', $linhas->keys()->all())->get();

        return [$salvos->whereNotNull('valor')->count(), $salvos->whereNotNull('pago_dia')->count()];
    }

    /** "1.234,56" ou "1234.56" ou "0" -> 1234.56; vazio -> null; texto que nao e numero -> false. */
    public static function numero(?string $texto): float|null|false
    {
        $t = trim((string) $texto);
        if ($t === '') {
            return null;
        }
        $t = str_replace(['R$', ' '], '', $t);
        if (str_contains($t, ',')) {
            $t = str_replace(['.', ','], ['', '.'], $t);
        }

        return is_numeric($t) ? (float) $t : false;
    }

    /**
     * Fecha o primeiro periodo aberto como pago: guarda o total, o pagamento, as linhas e os precos,
     * e marca os registros que estao no ar (os que ainda nao subiram ficam para depois).
     */
    public function fechar(array $periodo, array $dados, ?int $userId = null): AtualizacaoPeriodo
    {
        $cobranca = $this->montar($periodo);

        return DB::transaction(function () use ($periodo, $dados, $userId, $cobranca) {
            $pago = AtualizacaoPeriodo::create([
                'inicio' => $periodo['inicio']->toDateString(),
                'fim' => $periodo['fim']->toDateString(),
                'total' => $cobranca['total'],
                'valor_pago' => isset($dados['valor_pago']) && $dados['valor_pago'] !== '' ? round((float) $dados['valor_pago'], 2) : $cobranca['aReceber'],
                'pago_em' => $dados['pago_em'],
                'observacao' => $dados['observacao'] ?? null,
                'itens' => $cobranca['linhas'],
                'precos' => $cobranca['precos'],
                'user_id' => $userId,
            ]);
            Atualizacao::query()->whereIn('id', $cobranca['incluidos'])->whereNull('periodo_id')->update(['periodo_id' => $pago->id]);

            return $pago;
        });
    }

    /** Desfaz o fechamento do ultimo periodo pago pelo sistema: os registros voltam para a cobranca aberta. */
    public function reabrir(AtualizacaoPeriodo $pago): void
    {
        DB::transaction(function () use ($pago) {
            Atualizacao::query()->where('periodo_id', $pago->id)->update(['periodo_id' => null]);
            $pago->delete();
        });
    }

    /** O ultimo periodo pago pelo sistema pode ser reaberto (o pago antes do sistema, nao). */
    public function podeReabrir(AtualizacaoPeriodo $pago): bool
    {
        $ultimo = AtualizacaoPeriodo::query()->orderByDesc('fim')->orderByDesc('id')->first();

        return !$pago->antesDoSistema() && $ultimo?->id === $pago->id;
    }

    /** Total do primeiro periodo aberto (para o numero da tela do controle). */
    public function aberto(?Carbon $hoje = null): array
    {
        $periodo = $this->periodo(null, $hoje);

        return ['periodo' => $periodo, 'cobranca' => $this->montar($periodo)];
    }

    public function rotulo(Carbon $inicio, Carbon $fim): string
    {
        return $inicio->format($inicio->year === $fim->year ? 'd/m' : 'd/m/Y') . ' a ' . $fim->format('d/m/Y');
    }

    /** "R$ 1.405" (sem centavos quando o valor e inteiro) ou "R$ 12,50". */
    public static function reais(?float $valor): string
    {
        $valor = round((float) $valor, 2);
        $centavos = abs($valor - round($valor)) > 0.004;

        return 'R$ ' . number_format($valor, $centavos ? 2 : 0, ',', '.');
    }

    /** "18/11, 10:40 e 10:59" ou, em dias diferentes, "23/11, 10:59; 24/11, 15:12". Sem hora: "19/11". */
    public static function quando(array $momentos): string
    {
        $porDia = [];
        foreach ($momentos as $m) {
            $c = Carbon::parse($m);
            $dia = $c->format('d/m');
            $porDia[$dia] ??= [];
            if (strlen((string) $m) > 10) {
                $porDia[$dia][] = $c->format('H:i');
            }
        }
        $partes = [];
        foreach ($porDia as $dia => $horas) {
            $horas = array_values(array_unique($horas));
            $partes[] = $horas ? $dia . ', ' . self::lista($horas) : $dia;
        }

        return implode('; ', $partes);
    }

    /** "A, B e C" */
    public static function lista(array $itens): string
    {
        $itens = array_values(array_unique(array_filter(array_map('strval', $itens), fn ($i) => $i !== '')));
        if (count($itens) <= 1) {
            return $itens[0] ?? '';
        }
        $ultimo = array_pop($itens);

        return implode(', ', $itens) . ' e ' . $ultimo;
    }

    /** "2 telas", "1 tabela", "6" (categoria sem unidade). */
    public static function quantidade(string $categoria, int $n): string
    {
        $unidade = self::CATEGORIAS[$categoria]['unidade'] ?? null;

        return $unidade ? $n . ' ' . ($n === 1 ? $unidade[0] : $unidade[1]) : (string) $n;
    }

    /** "R$ 100 por tela", "R$ 25 cada". */
    public static function textoPreco(string $categoria, float $preco): string
    {
        return self::reais($preco) . ' ' . self::CATEGORIAS[$categoria]['preco'];
    }
}
