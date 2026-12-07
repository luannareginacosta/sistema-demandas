<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Atualizacoes\Atualizacao;
use App\Models\Atualizacoes\AtualizacaoBanco;
use App\Models\Atualizacoes\AtualizacaoCommit;
use App\Models\Atualizacoes\AtualizacaoRelatorio;
use App\Models\Atualizacoes\AtualizacaoTela;
use App\Services\Atualizacoes\Cobranca;
use App\Services\Atualizacoes\ConferenciaBanco;
use App\Services\Atualizacoes\ImportadorGit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Controle de atualizacoes (so perfil Master): cada atividade do SGD num tipo da cobranca (modulo
 * grande, implementacao, pequeno ajuste ou erro corrigido); as telas (nova so quando criada do
 * zero), os relatorios (uma linha por tela onde aparece) e as mudancas no banco, conferidas no
 * banco em uso. A cobranca do periodo fica no CobrancaController.
 */
class AtualizacaoController extends Controller
{
    public const ABAS = ['registros', 'telas', 'relatorios', 'banco'];

    public const MESES = [1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

    private const TABELAS = [
        'sgd_atualizacoes', 'sgd_atualizacao_telas', 'sgd_atualizacao_relatorios', 'sgd_atualizacao_banco',
        'sgd_atualizacao_commits', 'sgd_atualizacao_precos', 'sgd_atualizacao_periodos',
    ];

    /** Colunas que vieram depois das tabelas (o mesmo SQL cria): sem elas, a tela pede para rodar o SQL. */
    private const COLUNAS = [
        ['sgd_atualizacao_telas', 'arquivo'], ['sgd_atualizacao_relatorios', 'arquivo'],
        ['sgd_atualizacoes', 'periodo_id'], ['sgd_atualizacao_telas', 'feito_em'], ['sgd_atualizacao_relatorios', 'feito_em'],
    ];

    /** Filtro das abas Telas e Relatorios: criados do zero, algo novo ou ajustes. */
    public const ITENS = ['novo', 'implementacao', 'ajuste'];

    public function index(Request $request, ConferenciaBanco $conferencia, Cobranca $cobranca)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        $f = $this->filtros($request);
        $aba = in_array($request->query('aba'), self::ABAS, true) ? $request->query('aba') : 'registros';
        $registros = $this->registros($f);
        $contagem = $this->contar($registros, $conferencia);

        $lista = $f['tipo'] ? $registros->where('tipo', $f['tipo'])->values() : $registros;
        $porDia = $lista->groupBy(fn (Atualizacao $r) => $r->feito_em->toDateString());

        // Linhas das abas Telas, Relatorios e Banco, cada uma com o registro dela.
        // Nas telas e relatorios da para ver so os criados do zero, so o algo novo ou so os ajustes.
        $item = in_array($request->query('item'), self::ITENS, true) ? $request->query('item') : null;
        $telas = $this->filhos($registros, 'telas');
        $relatorios = $this->filhos($registros, 'relatorios');
        if ($item) {
            $telas = $telas->where('tipo', $item === 'novo' ? AtualizacaoTela::CRIADO : $item)->values();
            $relatorios = $relatorios->where('tipo', $item === 'novo' ? AtualizacaoRelatorio::CRIADO : $item)->values();
        }
        $banco = $this->filhos($registros, 'banco')->map(fn (AtualizacaoBanco $b) => ['linha' => $b, 'conferencia' => $conferencia->conferir($b)]);

        return view('admin.atualizacoes.index', [
            'f' => $f,
            'aba' => $aba,
            'item' => $item,
            'contagem' => $contagem,
            'porDia' => $porDia,
            'telas' => $telas,
            'relatorios' => $relatorios,
            // Para dizer se o ajuste foi numa tela (ou relatorio) nova ou velha
            'telasCriadas' => AtualizacaoTela::criadosNoControle(),
            'relatoriosCriados' => AtualizacaoRelatorio::criadosNoControle(),
            'banco' => $banco,
            'anos' => $this->anos(),
            'conferir' => Atualizacao::where('conferido', false)->count(),
            // Cobranca do periodo aberto (do dia 15 ao dia 15), que nao depende dos filtros
            'aberto' => $cobranca->aberto(),
        ]);
    }

    /** Relatorio para imprimir (ou salvar em PDF) com os mesmos filtros da tela. */
    public function imprimir(Request $request, ConferenciaBanco $conferencia)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        $f = $this->filtros($request);
        $registros = $this->registros($f);
        $lista = $f['tipo'] ? $registros->where('tipo', $f['tipo'])->values() : $registros;
        $estados = [];
        foreach ($registros->flatMap->banco as $b) {
            $estados[$b->id] = $conferencia->conferir($b);
        }

        return view('admin.atualizacoes.imprimir', [
            'f' => $f,
            'contagem' => $this->contar($registros, $conferencia),
            'porDia' => $lista->groupBy(fn (Atualizacao $r) => $r->feito_em->toDateString()),
            'estados' => $estados,
            'periodo' => $this->textoPeriodo($f),
            'telasCriadas' => AtualizacaoTela::criadosNoControle(),
            'relatoriosCriados' => AtualizacaoRelatorio::criadosNoControle(),
        ]);
    }

    public function create(Request $request)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        $registro = new Atualizacao([
            'feito_em' => now(),
            'tipo' => in_array($request->query('tipo'), array_keys(Atualizacao::TIPOS), true) ? $request->query('tipo') : 'implementacao',
            'situacao' => 'desenvolvimento',
            'area' => 'outros',
            'autor' => $this->autorPadrao($request->user()?->name),
        ]);

        return $this->form($registro);
    }

    /**
     * Feito por, ja preenchido com quem esta logado. Se o primeiro nome ja aparece num registro
     * ("Luanna", "Filemon Ferreira"), usa a mesma forma, para a lista ficar igual.
     */
    private function autorPadrao(?string $nome): ?string
    {
        $nome = trim((string) $nome);
        if ($nome === '') {
            return null;
        }
        $primeiro = fn (string $n) => Str::lower(Str::ascii(Str::before($n . ' ', ' ')));

        return Atualizacao::query()->whereNotNull('autor')->distinct()->pluck('autor')
            ->first(fn ($a) => $primeiro((string) $a) === $primeiro($nome)) ?? $nome;
    }

    public function edit(int $atualizacao)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        return $this->form(Atualizacao::with(['telas', 'relatorios', 'banco', 'commits'])->findOrFail($atualizacao));
    }

    public function store(Request $request, ImportadorGit $git)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        $dados = $this->validar($request);
        $registro = DB::transaction(function () use ($dados, $request, $git) {
            $registro = Atualizacao::create($dados['registro'] + [
                'origem' => 'manual',
                'conferido' => true,
                'user_id' => $request->user()?->id,
            ]);
            $this->salvarFilhos($registro, $dados, $git);

            return $registro;
        });

        return redirect()->route('atualizacoes.index', ['ano' => $registro->feito_em->year, 'mes' => $registro->feito_em->month])
            ->with('success', 'Registro “' . $registro->titulo . '” salvo.');
    }

    public function update(Request $request, int $atualizacao, ImportadorGit $git)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        $registro = Atualizacao::findOrFail($atualizacao);
        $dados = $this->validar($request);
        $eraParaConferir = !$registro->conferido;

        DB::transaction(function () use ($registro, $dados, $git) {
            $registro->update($dados['registro'] + ['conferido' => true]);
            $this->salvarFilhos($registro, $dados, $git);
        });

        $proximo = $eraParaConferir ? Atualizacao::where('conferido', false)->orderBy('feito_em')->orderBy('id')->first() : null;
        if ($proximo) {
            return redirect()->route('atualizacoes.edit', $proximo->id)
                ->with('success', 'Registro “' . $registro->titulo . '” conferido. Este é o próximo para conferir.');
        }

        return redirect()->route('atualizacoes.index', ['ano' => $registro->feito_em->year, 'mes' => $registro->feito_em->month])
            ->with('success', 'Registro “' . $registro->titulo . '” salvo.');
    }

    public function destroy(int $atualizacao)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        $registro = Atualizacao::findOrFail($atualizacao);
        DB::transaction(function () use ($registro) {
            $registro->telas()->delete();
            $registro->relatorios()->delete();
            $registro->banco()->delete();
            // Os commits continuam conhecidos (sem registro) para nao voltarem no "Buscar no Git".
            AtualizacaoCommit::where('atualizacao_id', $registro->id)->update(['atualizacao_id' => null]);
            $registro->delete();
        });

        return redirect()->route('atualizacoes.index')->with('success', 'Registro “' . $registro->titulo . '” excluído.');
    }

    /** Junta um registro (normalmente vindo do Git) a outro que ja existia: os commits passam para ele. */
    public function juntar(Request $request, int $atualizacao)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        $origem = Atualizacao::with(['telas', 'relatorios', 'banco', 'commits'])->findOrFail($atualizacao);
        $destino = Atualizacao::with(['telas', 'relatorios', 'banco', 'commits'])->findOrFail((int) $request->input('destino'));
        if ($destino->id === $origem->id) {
            return back()->withErrors(['destino' => 'Escolha outro registro para juntar.']);
        }

        DB::transaction(function () use ($origem, $destino, $request) {
            $hashesDestino = $destino->commits->pluck('hash')->all();
            foreach ($origem->commits as $c) {
                in_array($c->hash, $hashesDestino, true) ? $c->delete() : $c->update(['atualizacao_id' => $destino->id]);
            }

            if ($request->boolean('levar_sugestoes')) {
                $tem = fn (Collection $linhas, array $campos, $linha) => $linhas->contains(
                    fn ($l) => collect($campos)->every(fn ($c) => (string) $l->{$c} === (string) $linha->{$c})
                );
                // A mesma tela (o mesmo arquivo, ou o mesmo nome) ou o mesmo relatorio na mesma tela, com o
                // mesmo tipo, nao repete
                $mesmo = fn (Collection $linhas, $linha) => $linhas->contains(fn ($l) => $l->chave() === $linha->chave() && $l->tipo === $linha->tipo);
                $mesmoNaTela = fn (Collection $linhas, $linha) => $linhas->contains(fn ($l) => $l->chaveDaTela() === $linha->chaveDaTela() && $l->tipo === $linha->tipo);
                foreach ($origem->telas as $t) {
                    $mesmo($destino->telas, $t) ? $t->delete() : $t->update(['atualizacao_id' => $destino->id]);
                }
                foreach ($origem->relatorios as $r) {
                    $mesmoNaTela($destino->relatorios, $r) ? $r->delete() : $r->update(['atualizacao_id' => $destino->id]);
                }
                foreach ($origem->banco as $b) {
                    $tem($destino->banco, ['acao', 'tabela', 'itens'], $b) ? $b->delete() : $b->update(['atualizacao_id' => $destino->id]);
                }
            }

            $origem->telas()->delete();
            $origem->relatorios()->delete();
            $origem->banco()->delete();
            $origem->delete();

            if (in_array($destino->situacao, ['desenvolvimento', 'teste'], true)) {
                $destino->update(['situacao' => 'no_ar']);
            }
        });

        return redirect()->route('atualizacoes.edit', $destino->id)
            ->with('success', 'Os commits foram juntados a este registro' . ($destino->situacao === 'no_ar' ? ', que agora está “No ar”.' : '.'));
    }

    /** Alteracao e dados no banco: marca (ou desmarca) que ja foi aplicado. */
    public function marcarAplicado(int $item)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        $linha = AtualizacaoBanco::findOrFail($item);
        $linha->update(['aplicado_em' => $linha->aplicado_em ? null : now()->toDateString()]);

        return back()->with('success', $linha->aplicado_em
            ? 'Marcado como aplicado em ' . $linha->aplicado_em->format('d/m/Y') . '.'
            : 'Marcação de aplicado retirada.');
    }

    public function buscarGit(Request $request, ImportadorGit $importador)
    {
        if ($pendente = $this->semTabelas()) {
            return $pendente;
        }

        try {
            $r = $importador->importar($request->user()?->id);
        } catch (RuntimeException $e) {
            return back()->withErrors(['git' => $e->getMessage() . ' Outra forma: no servidor, rode php artisan sgd:atualizacoes-git.']);
        }

        if (!$r['commits']) {
            return back()->with('success', 'Nada novo no Git: todos os commits desde outubro de 2026 já estão no controle.');
        }

        return redirect()->route('atualizacoes.index', ['conferir' => '1'])
            ->with('success', $r['commits'] . ($r['commits'] === 1 ? ' commit novo virou ' : ' commits novos viraram ') . $r['registros']
                . ($r['registros'] === 1 ? ' registro' : ' registros') . ' para conferir. Abra cada um, ajuste o que precisar e salve.');
    }

    private function form(Atualizacao $registro)
    {
        // Para um registro vindo do Git: outros registros com que ele pode ser juntado.
        $candidatos = collect();
        $sugerido = null;
        if ($registro->exists && $registro->origem === 'git') {
            $candidatos = Atualizacao::where('id', '!=', $registro->id)
                ->orderByRaw("CASE WHEN situacao = 'no_ar' THEN 1 ELSE 0 END")
                ->orderByDesc('feito_em')
                ->limit(80)
                ->get(['id', 'titulo', 'feito_em', 'situacao', 'periodo_id']);
            $arquivos = $registro->banco->pluck('arquivo_sql')->filter()->unique()->all();
            if ($arquivos) {
                $sugerido = AtualizacaoBanco::whereIn('arquivo_sql', $arquivos)
                    ->where('atualizacao_id', '!=', $registro->id)
                    ->value('atualizacao_id');
            }
        }

        return view('admin.atualizacoes.form', [
            'registro' => $registro,
            'candidatos' => $candidatos,
            'sugerido' => $sugerido,
            'autores' => Atualizacao::query()->whereNotNull('autor')->distinct()->orderBy('autor')->pluck('autor'),
            // Para dizer quanto cada tipo vale, e se o registro ja foi pago
            'precos' => app(Cobranca::class)->precos(),
            'periodo' => $registro->periodo_id ? $registro->periodo : null,
        ]);
    }

    private function validar(Request $request): array
    {
        $v = $request->validate([
            'feito_em' => ['required', 'date'],
            'tipo' => ['required', Rule::in(array_keys(Atualizacao::TIPOS))],
            'area' => ['required', Rule::in(array_keys(Atualizacao::AREAS))],
            'titulo' => ['required', 'string', 'max:200'],
            'descricao' => ['nullable', 'string', 'max:10000'],
            'situacao' => ['required', Rule::in(array_keys(Atualizacao::SITUACOES))],
            'autor' => ['nullable', 'string', 'max:100'],
            'telas' => ['nullable', 'array', 'max:200'],
            'telas.*.nome' => ['nullable', 'string', 'max:150'],
            'telas.*.endereco' => ['nullable', 'string', 'max:255'],
            'telas.*.arquivo' => ['nullable', 'string', 'max:255'],
            'telas.*.tipo' => ['nullable', Rule::in(array_keys(AtualizacaoTela::TIPOS))],
            'telas.*.feito_em' => ['nullable', 'date'],
            'relatorios' => ['nullable', 'array', 'max:300'],
            'relatorios.*.nome' => ['nullable', 'string', 'max:150'],
            'relatorios.*.arquivo' => ['nullable', 'string', 'max:255'],
            'relatorios.*.tela' => ['nullable', 'string', 'max:255'],
            'relatorios.*.endereco' => ['nullable', 'string', 'max:255'],
            'relatorios.*.formato' => ['nullable', Rule::in(array_keys(AtualizacaoRelatorio::FORMATOS))],
            'relatorios.*.tipo' => ['nullable', Rule::in(array_keys(AtualizacaoRelatorio::TIPOS))],
            'relatorios.*.feito_em' => ['nullable', 'date'],
            'banco' => ['nullable', 'array', 'max:200'],
            'banco.*.acao' => ['nullable', Rule::in(array_keys(AtualizacaoBanco::ACOES))],
            'banco.*.tabela' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]*$/'],
            'banco.*.itens' => ['nullable', 'string', 'max:5000'],
            'banco.*.descricao' => ['nullable', 'string', 'max:255'],
            'banco.*.arquivo_sql' => ['nullable', 'string', 'max:255'],
            'banco.*.aplicado_em' => ['nullable', 'date'],
            'commits_novos' => ['nullable', 'string', 'max:2000'],
        ], [
            'titulo.required' => 'Escreva o que foi feito.',
            'feito_em.required' => 'Informe a data.',
            'banco.*.tabela.regex' => 'O nome da tabela só pode ter letras, números e _.',
        ], [
            'feito_em' => 'data',
            'titulo' => 'o que foi feito',
            'area' => 'área',
            'situacao' => 'situação',
        ]);

        $arquivo = fn ($linha) => ltrim(str_replace('\\', '/', trim((string) ($linha['arquivo'] ?? ''))), '/') ?: null;
        // Dia e hora em que a tela (ou o relatorio) ficou pronta: vem escondida no formulario
        $hora = fn ($linha) => !empty($linha['feito_em']) ? Carbon::parse($linha['feito_em'])->format('Y-m-d H:i:s') : null;
        $telas = collect($v['telas'] ?? [])
            ->filter(fn ($t) => trim((string) ($t['nome'] ?? '')) !== '')
            ->map(fn ($t) => [
                'nome' => trim($t['nome']),
                'endereco' => trim((string) ($t['endereco'] ?? '')) ?: null,
                'arquivo' => $arquivo($t),
                'tipo' => $t['tipo'] ?? AtualizacaoTela::CRIADO,
                'feito_em' => $hora($t),
            ])->values()->all();

        // Relatorio: uma linha por tela onde aparece. O mesmo relatorio na mesma tela, com o mesmo tipo, nao repete.
        $relatorios = [];
        foreach ($v['relatorios'] ?? [] as $r) {
            if (trim((string) ($r['nome'] ?? '')) === '') {
                continue;
            }
            $linha = [
                'nome' => trim($r['nome']),
                'arquivo' => $arquivo($r),
                'tela' => trim((string) ($r['tela'] ?? '')) ?: null,
                'endereco' => trim((string) ($r['endereco'] ?? '')) ?: null,
                'formato' => $r['formato'] ?? 'pdf',
                'tipo' => $r['tipo'] ?? AtualizacaoRelatorio::CRIADO,
                'feito_em' => $hora($r),
            ];
            $chave = Str::lower(Str::ascii(($linha['arquivo'] ?? $linha['nome']) . '|' . $linha['tela'] . '|' . $linha['tipo']));
            $relatorios[$chave] ??= $linha;
        }
        $relatorios = array_values($relatorios);

        $banco = collect($v['banco'] ?? [])
            ->filter(fn ($b) => !empty($b['acao']) && (trim((string) ($b['tabela'] ?? '')) !== '' || trim((string) ($b['descricao'] ?? '')) !== ''))
            ->map(fn ($b) => [
                'acao' => $b['acao'],
                'tabela' => trim((string) ($b['tabela'] ?? '')) ?: null,
                'itens' => trim((string) preg_replace('/\s*[,;\n]+\s*/', ', ', (string) ($b['itens'] ?? '')), ', ') ?: null,
                'descricao' => trim((string) ($b['descricao'] ?? '')) ?: null,
                'arquivo_sql' => trim((string) ($b['arquivo_sql'] ?? '')) ?: null,
                'aplicado_em' => $b['aplicado_em'] ?? null,
            ])->values()->all();

        preg_match_all('/\b[0-9a-f]{7,40}\b/i', (string) ($v['commits_novos'] ?? ''), $m);

        return [
            'registro' => [
                'feito_em' => $v['feito_em'],
                'tipo' => $v['tipo'],
                'area' => $v['area'],
                'titulo' => trim($v['titulo']),
                'descricao' => trim((string) ($v['descricao'] ?? '')) ?: null,
                'situacao' => $v['situacao'],
                'autor' => trim((string) ($v['autor'] ?? '')) ?: null,
            ],
            'telas' => $telas,
            'relatorios' => $relatorios,
            'banco' => $banco,
            'commits' => array_values(array_unique(array_map('strtolower', $m[0]))),
        ];
    }

    /** Troca as telas, relatorios e banco pelo que veio do formulario e liga os commits informados. */
    private function salvarFilhos(Atualizacao $registro, array $dados, ImportadorGit $git): void
    {
        $registro->telas()->delete();
        $registro->relatorios()->delete();
        $registro->banco()->delete();
        foreach ($dados['telas'] as $t) {
            $registro->telas()->create($t);
        }
        foreach ($dados['relatorios'] as $r) {
            $registro->relatorios()->create($r);
        }
        foreach ($dados['banco'] as $b) {
            $registro->banco()->create($b);
        }

        foreach ($dados['commits'] as $hash) {
            $info = $git->detalhesDoCommit($hash);
            $completo = $info['hash'] ?? $hash;
            if ($registro->commits()->where('hash', $completo)->exists()) {
                continue;
            }
            $registro->commits()->create([
                'hash' => $completo,
                'autor' => $info['autor'] ?? null,
                'feito_em' => $info['data'] ?? null,
                'mensagem' => $info['assunto'] ?? 'Ligado à mão',
            ]);
        }
    }

    private function registros(array $f): Collection
    {
        return Atualizacao::filtrar($f)
            ->with(['telas', 'relatorios', 'banco', 'commits'])
            ->orderByDesc('feito_em')
            ->orderByDesc('id')
            ->get();
    }

    /** Linhas filhas (telas, relatorios ou banco) de todos os registros, cada uma com o seu registro. */
    private function filhos(Collection $registros, string $relacao): Collection
    {
        return $registros->flatMap(fn (Atualizacao $r) => $r->{$relacao}->each(fn ($linha) => $linha->setRelation('atualizacao', $r)))->values();
    }

    private function contar(Collection $registros, ConferenciaBanco $conferencia): array
    {
        $telas = $registros->flatMap->telas;
        $relatorios = $registros->flatMap->relatorios;
        $banco = $registros->flatMap->banco;
        // Tela: uma por arquivo em cada registro (o mesmo arquivo em duas linhas conta uma vez).
        // Relatorio: um por tela onde aparece (e quantos arquivos sao, para a dica).
        $porArquivo = fn (Collection $itens) => $itens->unique(fn ($i) => $i->atualizacao_id . '|' . $i->chave())->count();
        $porTela = fn (Collection $itens) => $itens->unique(fn ($i) => $i->atualizacao_id . '|' . $i->chaveDaTela())->count();
        $novos = $relatorios->where('tipo', AtualizacaoRelatorio::CRIADO);

        return [
            'registros' => $registros->count(),
            'modulos' => $registros->where('tipo', 'modulo')->count(),
            'implementacoes' => $registros->where('tipo', 'implementacao')->count(),
            'ajustes' => $registros->where('tipo', 'ajuste')->count(),
            'erros' => $registros->where('tipo', 'erro')->count(),
            'telas_novas' => $porArquivo($telas->where('tipo', AtualizacaoTela::CRIADO)),
            'telas_implementacao' => $porArquivo($telas->where('tipo', 'implementacao')),
            'telas_ajustadas' => $porArquivo($telas->where('tipo', 'ajuste')),
            'relatorios_novos' => $porTela($novos),
            'relatorios_novos_arquivos' => $porArquivo($novos),
            'relatorios_implementacao' => $porTela($relatorios->where('tipo', 'implementacao')),
            'relatorios_ajustados' => $porTela($relatorios->where('tipo', 'ajuste')),
            'mexeram_banco' => $registros->filter(fn (Atualizacao $r) => $r->banco->isNotEmpty())->count(),
            'tabelas' => $banco->where('acao', 'tabela_nova')->count(),
            'colunas' => $banco->sum(fn (AtualizacaoBanco $b) => $b->quantidadeColunas()),
            'indices' => $banco->where('acao', 'indice')->sum(fn (AtualizacaoBanco $b) => max(1, count($b->listaItens()))),
            'outras_banco' => $banco->whereIn('acao', ['alteracao', 'dados'])->count(),
            'banco_pendentes' => $conferencia->pendentes($banco),
            'conferir' => $registros->where('conferido', false)->count(),
        ];
    }

    private function filtros(Request $request): array
    {
        $ano = (string) $request->query('ano', '');
        $mes = (int) $request->query('mes', 0);
        $texto = fn (string $campo, array $validos) => array_key_exists((string) $request->query($campo, ''), $validos) ? (string) $request->query($campo) : null;

        return [
            'ano' => preg_match('/^20\d{2}$/', $ano) ? $ano : null,
            'mes' => $mes >= 1 && $mes <= 12 ? $mes : null,
            'tipo' => $texto('tipo', Atualizacao::TIPOS),
            'area' => $texto('area', Atualizacao::AREAS),
            'situacao' => $texto('situacao', Atualizacao::SITUACOES),
            'busca' => trim(mb_substr((string) $request->query('busca', ''), 0, 100)) ?: null,
            'conferir' => $request->query('conferir') === '1' ? '1' : null,
        ];
    }

    private function anos(): array
    {
        $anos = Atualizacao::query()->pluck('feito_em')->map(fn ($d) => $d->year)->push((int) now()->year)->unique()->sortDesc()->values()->all();

        return array_map('strval', $anos);
    }

    private function textoPeriodo(array $f): string
    {
        if ($f['mes'] && $f['ano']) {
            return self::MESES[$f['mes']] . ' de ' . $f['ano'];
        }
        if ($f['ano']) {
            return 'Ano de ' . $f['ano'];
        }
        if ($f['mes']) {
            return self::MESES[$f['mes']] . ' (todos os anos)';
        }

        return 'Todo o período';
    }

    private function semTabelas()
    {
        return self::pendente();
    }

    /** Sem as tabelas ou as colunas novas do controle, a tela pede para rodar o SQL (em vez de dar erro). */
    public static function pendente()
    {
        foreach (self::TABELAS as $tabela) {
            if (!Schema::hasTable($tabela)) {
                return response()->view('admin.atualizacoes.pendente');
            }
        }
        foreach (self::COLUNAS as [$tabela, $coluna]) {
            if (!Schema::hasColumn($tabela, $coluna)) {
                return response()->view('admin.atualizacoes.pendente');
            }
        }

        return null;
    }
}
