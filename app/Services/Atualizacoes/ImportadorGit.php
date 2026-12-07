<?php

namespace App\Services\Atualizacoes;

use App\Models\Atualizacoes\Atualizacao;
use App\Models\Atualizacoes\AtualizacaoCommit;
use App\Models\Atualizacoes\AtualizacaoRelatorio;
use App\Models\Atualizacoes\AtualizacaoTela;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * "Buscar no Git" do Controle de atualizacoes.
 *
 * Le os commits do Git da pasta do sistema (no servidor, o que ja foi para o ar) desde INICIO
 * e transforma os que ainda nao estao no controle em registros "para conferir", ja com:
 * - atividade (os tipos da cobranca): erro corrigido pelas palavras da mensagem (corrige, erro...);
 *   modulo grande quando criou a ligacao de uma area nova (um ServiceProvider ou um arquivo de rotas
 *   novo); implementacao quando criou tela ou relatorio; senao pequeno ajuste (tabela nova conta a
 *   parte, como API, em qualquer tipo). Area pelos
 *   arquivos mexidos. "Algo novo" numa tela que ja existia nao da para saber pelo Git: vem como
 *   ajuste, e quem confere troca;
 * - telas: nova so quando o arquivo da tela foi criado (uma por tela: criar e editar no mesmo
 *   formulario, abas e tipos contam uma vez); tela que ja existia e mudou e ajuste;
 * - relatorios: uma linha por tela onde aparece (a rota de PDF com uma lista de valores, como
 *   /listagem/{tipo}/pdf, vira uma linha por valor); arquivo criado = criado do zero, arquivo
 *   mexido = ajuste;
 * - ajustes em telas e em relatorios: so ate MAX_AJUSTES; mais que isso no mesmo pedido e tarefa
 *   em serie (como o padrao visual em todas as telas) e conta so a atividade;
 * - banco: CREATE TABLE, ADD COLUMN, ADD INDEX e UPDATE/INSERT dos SQL de database/sql
 *   e as tabelas/colunas das migrations novas.
 * Tela ou relatorio que ja esta no controle (mesmo arquivo) vem com o mesmo nome e endereco (o
 * relatorio, com o mesmo arquivo e endereco, vem tambem com o nome da tela).
 * Tudo e sugestao: quem confere ajusta no formulario.
 */
class ImportadorGit
{
    /** Commits antes disso ficam fora do controle (o registro comeca em outubro de 2026). */
    public const INICIO = '2026-12-07';

    private const SEP_COMMIT = "\x1e";
    private const SEP_CAMPO = "\x1f";
    private const SEP_ARQUIVOS = "\x1d";

    /** Primeira area cujo padrao combina com o caminho do arquivo ganha o ponto. */
    private const AREAS_POR_ARQUIVO = [
        'administracao' => '#atualizac#i',
        'relatorios' => '#(relatorio|/exports/)#i',
        'dashboard' => '#dashboard#i',
        'inicio' => '#(homecontroller|/home\.blade)#i',
        'mapa' => '#mapa#i',
        'chat' => '#chat#i',
        'notificacoes' => '#notifica#i',
        'cadastros' => '#(setor|secretaria|solicitante|categoria)#i',
        'acesso' => '#(user|auth|cliente|municipio|primeiroacesso|primeiro-acesso)#i',
        'visual' => '#(\.css$|/components/|/layouts/)#i',
        'servidor' => '#(^config/|deploy|^bootstrap/|^routes/console)#i',
        'demandas' => '#demanda#i',
    ];

    private const PARECE_RELATORIO = '/(pdf|excel|csv|relatorio|imprimir|exportar|laudo|extrato)/i';

    private const NAO_E_TELA = '/(^\/api|api-mobile|progresso|processar|arquivo|download|\.zip|\.json|ajax|deploy|^\/up$)/i';

    /** Vistas .blade que nao sao telas (pedacos, componentes, layouts, avisos). */
    private const NAO_E_VISTA_DE_TELA = '#(^|/)(partials|components|layouts|emails|pdf|errors|vendor)/|(^|/)_[^/]*$|(^|/)pendente$#';

    /** Arquivos de relatorio fora das vistas: Excel (Exports) e classes que montam PDF ou relatorio. */
    private const ARQUIVO_DE_RELATORIO = '#^(app/Exports/.+|app/(Support|Services)/[^/]*(Pdf|Relatorio)[^/]*)\.php$#i';

    /** Arquivos que ligam uma area nova (modulo grande): um ServiceProvider ou um arquivo de rotas novo. */
    private const LIGA_MODULO = '#^(app/Providers/\w+ServiceProvider\.php|routes/(?!(web|api|console|channels)\.php$)[\w-]+\.php)$#';

    /** Mais telas (ou relatorios) mexidos que isso no mesmo pedido e tarefa em serie: conta so a atividade. */
    public const MAX_AJUSTES = 5;

    /** Conteudo de arquivos ja lidos do Git: [hash:caminho => texto]. */
    private array $lidos = [];

    private string $pasta;

    public function __construct(?string $pasta = null)
    {
        $this->pasta = rtrim($pasta ?? base_path(), '/');
    }

    /**
     * Cria os registros dos commits novos.
     *
     * @return array{commits: int, registros: int, ids: array<int, int>}
     */
    public function importar(?int $userId = null): array
    {
        $commits = $this->lerCommits();

        // Commit ja ligado (ou ja visto e deixado de fora) nao volta. Compara pelos 7 primeiros
        // caracteres, porque um commit ligado a mao pode ter sido digitado com o hash curto.
        $conhecidos = [];
        foreach (AtualizacaoCommit::query()->pluck('hash') as $hash) {
            $conhecidos[substr(strtolower((string) $hash), 0, 7)] = true;
        }
        $novos = array_filter($commits, fn (array $c) => !isset($conhecidos[substr($c['hash'], 0, 7)]));
        if (!$novos) {
            return ['commits' => 0, 'registros' => 0, 'ids' => []];
        }

        // O mesmo commit enviado mais de uma vez (mesma mensagem) vira um registro so.
        $grupos = [];
        foreach ($novos as $c) {
            $grupos[$this->chave($c['assunto'])][] = $c;
        }

        $rotas = $this->rotasGet();
        $ids = [];
        DB::transaction(function () use ($grupos, $rotas, $userId, &$ids) {
            foreach ($grupos as $lista) {
                usort($lista, fn (array $a, array $b) => strcmp($a['data'], $b['data']));
                $ids[] = $this->criarRegistro($lista, $rotas, $userId)->id;
            }
        });

        return ['commits' => count($novos), 'registros' => count($ids), 'ids' => $ids];
    }

    /**
     * Commits desde INICIO, sem os de merge, do mais novo para o mais antigo.
     *
     * @return array<string, array{hash: string, autor: string, data: string, assunto: string, corpo: string, arquivos: array<string, string>}>
     */
    public function lerCommits(): array
    {
        $saida = $this->git([
            // Com a hora: so a data, o git usa a hora de agora (e perde os commits do comeco do dia)
            'log', '--since=' . self::INICIO . ' 00:00:00', '--no-merges', '--name-status',
            '--format=%x1e%H%x1f%an%x1f%aI%x1f%B%x1d',
        ]);

        $commits = [];
        foreach (explode(self::SEP_COMMIT, $saida) as $bloco) {
            if (trim($bloco) === '') {
                continue;
            }
            [$cabecalho, $resto] = array_pad(explode(self::SEP_ARQUIVOS, $bloco, 2), 2, '');
            $campos = explode(self::SEP_CAMPO, $cabecalho, 4);
            if (count($campos) < 4 || !preg_match('/^[0-9a-f]{40}$/', trim($campos[0]))) {
                continue;
            }
            [$hash, $autor, $data, $mensagem] = array_map('trim', $campos);
            $linhas = preg_split('/\R/', $mensagem) ?: [];
            $assunto = trim((string) array_shift($linhas));
            $corpo = trim(implode("\n", array_filter(
                $linhas,
                fn (string $l) => !preg_match('/^\s*(Co-Authored-By|Claude-Session|Signed-off-by)\s*:/i', $l)
            )));

            $commits[$hash] = [
                'hash' => $hash,
                'autor' => $autor,
                'data' => $data,
                'assunto' => $assunto !== '' ? $assunto : '(commit sem mensagem)',
                'corpo' => $corpo,
                'arquivos' => $this->arquivos($resto),
            ];
        }

        return $commits;
    }

    /**
     * Hash completo, autor, data e mensagem de um commit (para ligar um commit a mao).
     * Null quando o Git nao responde ou o commit nao existe aqui.
     *
     * @return array{hash: string, autor: string, data: string, assunto: string}|null
     */
    public function detalhesDoCommit(string $hash): ?array
    {
        if (!preg_match('/^[0-9a-f]{7,40}$/i', $hash)) {
            return null;
        }
        try {
            $saida = trim($this->git(['show', '-s', '--format=%H%x1f%an%x1f%aI%x1f%s', strtolower($hash)]));
        } catch (RuntimeException) {
            return null;
        }
        $campos = explode(self::SEP_CAMPO, $saida, 4);
        if (count($campos) < 4 || !preg_match('/^[0-9a-f]{40}$/', $campos[0])) {
            return null;
        }

        return [
            'hash' => $campos[0],
            'autor' => Str::limit($campos[1], 95),
            'data' => Carbon::parse($campos[2])->format('Y-m-d H:i:s'),
            'assunto' => Str::limit($campos[3], 250),
        ];
    }

    /**
     * Mudancas no banco encontradas num arquivo SQL (CREATE TABLE, ADD COLUMN, ADD INDEX,
     * MODIFY/CHANGE/DROP e UPDATE/INSERT/DELETE). Entende o SQL escrito dentro de texto
     * ('ALTER TABLE ... ADD COLUMN ...'), como nos arquivos de database/sql.
     *
     * @return array<int, array<string, ?string>>
     */
    public function lerSql(string $sql, string $arquivo): array
    {
        $tabelas = $colunas = $indices = $alteracoes = [];

        if (preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $sql, $m)) {
            foreach ($m[1] as $t) {
                $tabelas[$t] = true;
            }
        }

        if (preg_match_all('/ALTER\s+TABLE\s+`?(\w+)`?(.*?)(?=;|\'|$)/is', $sql, $m, PREG_SET_ORDER)) {
            foreach ($m as $alter) {
                [, $tabela, $resto] = $alter;
                if (preg_match_all('/\bADD\s+(?:UNIQUE\s+|FULLTEXT\s+|SPATIAL\s+)?(?:INDEX|KEY)\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $resto, $ix)) {
                    foreach ($ix[1] as $i) {
                        $indices[$tabela][$i] = true;
                    }
                }
                if (preg_match_all('/\bADD\s+(?:COLUMN\s+)?(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $resto, $cx)) {
                    foreach ($cx[1] as $c) {
                        if (!in_array(strtoupper($c), ['INDEX', 'KEY', 'UNIQUE', 'CONSTRAINT', 'PRIMARY', 'FOREIGN', 'FULLTEXT', 'SPATIAL', 'COLUMN', 'IF'], true)) {
                            $colunas[$tabela][$c] = true;
                        }
                    }
                }
                if (preg_match('/\b(MODIFY|CHANGE|DROP|RENAME|ALTER\s+COLUMN)\b/i', $resto)) {
                    $alteracoes[$tabela] = true;
                }
            }
        }

        $linhas = [];
        foreach (array_keys($tabelas) as $t) {
            $linhas[] = $this->linhaBanco('tabela_nova', $t, null, null, $arquivo);
        }
        foreach ($colunas as $t => $lista) {
            if (!isset($tabelas[$t])) {
                $linhas[] = $this->linhaBanco('colunas_novas', $t, implode(', ', array_keys($lista)), null, $arquivo);
            }
        }
        foreach ($indices as $t => $lista) {
            if (!isset($tabelas[$t])) {
                $linhas[] = $this->linhaBanco('indice', $t, implode(', ', array_keys($lista)), null, $arquivo);
            }
        }
        foreach (array_keys($alteracoes) as $t) {
            $linhas[] = $this->linhaBanco('alteracao', $t, null, 'O SQL altera ou apaga colunas que já existiam', $arquivo);
        }
        if (preg_match('/^\s*(UPDATE|INSERT|DELETE|REPLACE)\b/im', $sql)) {
            $linhas[] = $this->linhaBanco('dados', null, null, 'O SQL também grava ou corrige dados (UPDATE, INSERT ou DELETE)', $arquivo);
        }

        return $linhas;
    }

    /**
     * Tabelas e colunas criadas pelo up() de uma migration.
     *
     * @return array<int, array<string, ?string>>
     */
    public function lerMigration(string $php, string $arquivo): array
    {
        $up = preg_match('/function\s+up\s*\(.*?(?=function\s+down\s*\(|$)/is', $php, $m) ? $m[0] : $php;
        $linhas = [];

        if (preg_match_all('/Schema::create\(\s*[\'"](\w+)[\'"]/', $up, $m)) {
            foreach (array_unique($m[1]) as $t) {
                $linhas[] = $this->linhaBanco('tabela_nova', $t, null, null, $arquivo);
            }
        }

        $tipos = 'string|char|text|tinyText|mediumText|longText|integer|tinyInteger|smallInteger|mediumInteger|bigInteger'
            . '|unsignedInteger|unsignedTinyInteger|unsignedSmallInteger|unsignedMediumInteger|unsignedBigInteger|decimal'
            . '|unsignedDecimal|float|double|boolean|date|dateTime|dateTimeTz|time|timeTz|timestamp|timestampTz|year|json'
            . '|jsonb|uuid|ulid|foreignId|enum|set|binary|ipAddress|macAddress';
        $porTabela = [];
        if (preg_match_all('/Schema::table\(\s*[\'"](\w+)[\'"](.*?)(?=Schema::(?:table|create)\(|$)/s', $up, $m, PREG_SET_ORDER)) {
            foreach ($m as $bloco) {
                [, $t, $corpo] = $bloco;
                if (preg_match_all('/\$table->(?:' . $tipos . ')\(\s*[\'"](\w+)[\'"]/', $corpo, $c)) {
                    foreach ($c[1] as $coluna) {
                        $porTabela[$t][$coluna] = true;
                    }
                }
            }
        }
        foreach ($porTabela as $t => $lista) {
            $linhas[] = $this->linhaBanco('colunas_novas', $t, implode(', ', array_keys($lista)), null, $arquivo);
        }

        return $linhas;
    }

    private function criarRegistro(array $lista, array $rotas, ?int $userId): Atualizacao
    {
        $primeiro = $lista[0];
        $ultimo = $lista[count($lista) - 1];

        // caminho => status (A = criado) e o ultimo commit que mexeu nele
        $arquivos = [];
        foreach ($lista as $c) {
            foreach ($c['arquivos'] as $caminho => $status) {
                $antes = $arquivos[$caminho]['status'] ?? null;
                $arquivos[$caminho] = ['status' => $antes === 'A' ? 'A' : $status, 'hash' => $c['hash']];
            }
        }

        $telasERelatorios = $this->sugerirTelasERelatorios($arquivos, $rotas);
        $banco = $this->sugerirBanco($arquivos);
        // Criou tela ou relatorio: implementacao (ou modulo grande, se ligou uma area nova). Tabela nova
        // conta a parte, como API, em qualquer tipo.
        $criouAlgo = collect($telasERelatorios)->contains(
            fn (array $s) => $s[1]['tipo'] === ($s[0] === 'telas' ? AtualizacaoTela::CRIADO : AtualizacaoRelatorio::CRIADO)
        );
        $modulo = collect($arquivos)->contains(fn (array $info, string $caminho) => $info['status'] === 'A' && preg_match(self::LIGA_MODULO, $caminho));

        $registro = Atualizacao::create([
            'feito_em' => Carbon::parse($ultimo['data'])->toDateString(),
            'tipo' => $this->tipo($primeiro['assunto'], $criouAlgo, $modulo),
            'area' => $this->area(array_keys($arquivos)),
            'titulo' => Str::limit(Str::ucfirst($primeiro['assunto']), 195),
            'descricao' => $this->descricao($lista),
            'situacao' => 'no_ar',
            'autor' => $this->autor($primeiro['autor']),
            'origem' => 'git',
            'conferido' => false,
            'user_id' => $userId,
        ]);

        foreach ($telasERelatorios as [$relacao, $dados]) {
            $registro->{$relacao}()->create($dados);
        }
        foreach ($banco as $dados) {
            $registro->banco()->create($dados);
        }
        foreach ($lista as $c) {
            $registro->commits()->create([
                'hash' => $c['hash'],
                'autor' => Str::limit($c['autor'], 95),
                'feito_em' => Carbon::parse($c['data'])->format('Y-m-d H:i:s'),
                'mensagem' => Str::limit($c['assunto'], 250),
            ]);
        }

        return $registro;
    }

    /**
     * Atividade: erro corrigido pelas palavras da mensagem (corrige, erro, bug...); modulo grande quando
     * ligou uma area nova; implementacao quando criou tela ou relatorio; senao pequeno ajuste.
     * E sugestao: quem confere ajusta.
     */
    private function tipo(string $assunto, bool $criouAlgo, bool $modulo = false): string
    {
        $a = Str::lower(Str::ascii($assunto));
        // "corrige", "conserta", "erro", "bug"... ("Conferencia com correcao" e funcao nova, nao conserto)
        if (preg_match('/(^correc|\bcorrig|\bconserta|\bbug\b|quebrad|nao abre|nao mostra|nao aparece|nao funciona)|\bfix(\b|\(|:)|\berro\b/', $a)) {
            return 'erro';
        }
        if ($modulo) {
            return 'modulo';
        }

        return $criouAlgo ? 'implementacao' : 'ajuste';
    }

    private function area(array $caminhos): string
    {
        $pontos = [];
        foreach ($caminhos as $c) {
            if (str_starts_with($c, 'docs/') || str_starts_with($c, 'tests/')) {
                continue;
            }
            foreach (self::AREAS_POR_ARQUIVO as $area => $regex) {
                if (preg_match($regex, $c)) {
                    $pontos[$area] = ($pontos[$area] ?? 0) + 1;
                    break;
                }
            }
        }
        if (!$pontos) {
            return 'outros';
        }
        arsort($pontos);

        return (string) array_key_first($pontos);
    }

    private function descricao(array $lista): ?string
    {
        $partes = [];
        foreach ($lista as $c) {
            if ($c['corpo'] !== '' && !in_array($c['corpo'], $partes, true)) {
                $partes[] = $c['corpo'];
            }
        }
        $texto = trim(implode("\n\n", $partes));

        return $texto === '' ? null : Str::limit($texto, 5000);
    }

    /** Feito por: sempre a pessoa que fez o commit (o usuario do GitHub vira o nome). */
    private function autor(string $nome): string
    {
        return Str::contains(Str::lower($nome), 'luanna') ? 'Luanna' : $nome;
    }

    private function chave(string $assunto): string
    {
        return (string) preg_replace('/\s+/', ' ', Str::lower(Str::ascii(trim($assunto))));
    }

    /** @return array<string, string> caminho => status (A, M, D, R...) */
    private function arquivos(string $texto): array
    {
        $lista = [];
        foreach (preg_split('/\R/', $texto) ?: [] as $linha) {
            $partes = explode("\t", trim($linha));
            if (count($partes) < 2) {
                continue;
            }
            $status = strtoupper(substr($partes[0], 0, 1));
            $caminho = (string) end($partes); // renomeado/copiado: vale o caminho novo
            if (str_starts_with(basename($caminho), '._')) {
                continue;
            }
            $lista[$caminho] = $status === 'R' || $status === 'C' ? 'A' : $status;
        }

        return $lista;
    }

    /** Rotas GET dos controllers do sistema, com o arquivo do controller. */
    private function rotasGet(): array
    {
        $lista = [];
        foreach (Route::getRoutes()->getRoutes() as $rota) {
            if (!in_array('GET', $rota->methods(), true)) {
                continue;
            }
            $acao = $rota->getActionName();
            if (!str_contains($acao, '@')) {
                continue;
            }
            [$classe] = explode('@', $acao, 2);
            if (!str_starts_with($classe, 'App\\')) {
                continue;
            }
            $lista[] = [
                'uri' => '/' . ltrim($rota->uri(), '/'),
                'nome' => (string) $rota->getName(),
                'arquivo' => 'app/' . str_replace('\\', '/', substr($classe, 4)) . '.php',
                'acao' => $acao,
                'wheres' => $rota->wheres,
            ];
        }

        return $lista;
    }

    /**
     * Telas e relatorios mexidos no pedido.
     *
     * Telas: das rotas de controller novo (uma por tela: o mesmo arquivo de tela, como criar e editar
     * no mesmo formulario, conta uma vez) e dos arquivos .blade de tela. Arquivo criado = tela nova;
     * arquivo que ja existia e mudou = ajuste.
     * Relatorios: uma linha por tela onde aparece (rota de PDF/Excel/impressao de controller novo, uma
     * por valor da lista; Export, classe de PDF ou vista de relatorio que nenhuma rota trouxe).
     * Ajustes (telas ou relatorios mexidos): so ate MAX_AJUSTES de cada; mais e tarefa em serie.
     *
     * @return array<int, array{0: string, 1: array<string, ?string>}> [relacao, dados]
     */
    private function sugerirTelasERelatorios(array $arquivos, array $rotas): array
    {
        $status = fn (?string $c) => $c !== null ? ($arquivos[$c]['status'] ?? null) : null;
        $controllersNovos = [];
        foreach ($arquivos as $caminho => $info) {
            if ($info['status'] === 'A' && str_starts_with($caminho, 'app/Http/Controllers/')) {
                $controllersNovos[$caminho] = $info['hash'];
            }
        }
        $telas = $relatorios = $acoesVistas = $arquivosDeRelatorio = [];

        foreach ($rotas as $r) {
            if (!isset($controllersNovos[$r['arquivo']]) || preg_match(self::NAO_E_TELA, $r['uri'])) {
                continue;
            }
            $corpo = $this->corpoDoMetodo($controllersNovos[$r['arquivo']], $r['arquivo'], $r['acao']);
            $texto = $r['nome'] . ' ' . $r['uri'];

            if (preg_match(self::PARECE_RELATORIO, $texto)) {
                // Uma linha por tela onde aparece: a rota com lista de valores vira uma linha por valor
                $arquivo = $this->arquivoDoRelatorio($corpo, $arquivos);
                if ($arquivo !== null) {
                    $arquivosDeRelatorio[$arquivo] = true;
                }
                foreach ($this->expandir($r['uri'], $r['wheres']) as [$endereco, $valor]) {
                    $chave = ($arquivo ?? 'rota:' . $r['acao']) . '|' . $endereco;
                    $relatorios[$chave] ??= $this->relatorioConhecido($arquivo, $endereco) + [
                        'nome' => $this->nomeDaRota($r['nome'], $r['uri']),
                        'arquivo' => $arquivo,
                        'tela' => $valor !== null ? Str::headline($valor) : null,
                        'endereco' => Str::limit($endereco, 250),
                        'formato' => preg_match('/pdf/i', $texto) ? 'pdf' : (preg_match('/(excel|csv|exportar)/i', $texto) ? 'excel' : 'impressao'),
                        'tipo' => $arquivo && $status($arquivo) !== 'A' ? 'ajuste' : AtualizacaoRelatorio::CRIADO,
                    ];
                }
            } elseif (!isset($acoesVistas[$r['acao']])) {
                $acoesVistas[$r['acao']] = true;
                $arquivo = $this->vistaDoMetodo($corpo);
                if ($arquivo !== null && $status($arquivo) === null) {
                    continue; // abre uma tela que ja existia e nao mudou
                }
                $chave = $arquivo ?? 'rota:' . $r['acao'];
                if (!isset($telas[$chave])) {
                    $telas[$chave] = $this->conhecido(AtualizacaoTela::class, $arquivo) + [
                        'nome' => $this->nomeDaRota($r['nome'], $r['uri']),
                        'endereco' => Str::limit($r['uri'], 250),
                        'arquivo' => $arquivo,
                        'tipo' => $arquivo && $status($arquivo) !== 'A' ? 'ajuste' : AtualizacaoTela::CRIADO,
                    ];
                }
            }
        }

        // Arquivos de relatorio (vista de relatorio, Export, classe de PDF) e telas que nenhuma rota trouxe
        $telasMexidas = $relatoriosMexidos = [];
        foreach ($arquivos as $caminho => $info) {
            if ($info['status'] === 'D' || isset($arquivosDeRelatorio[$caminho]) || isset($telas[$caminho])) {
                continue;
            }
            $vista = preg_match('#^resources/views/(.+)\.blade\.php$#', $caminho, $m) ? $m[1] : null;
            if ($vista !== null && preg_match(self::NAO_E_VISTA_DE_TELA, $vista)) {
                continue;
            }
            if (($vista !== null && $this->vistaDeRelatorio($vista)) || preg_match(self::ARQUIVO_DE_RELATORIO, $caminho)) {
                $dados = $this->relatorioConhecido($caminho, null) + [
                    'nome' => $vista !== null ? $this->nomeDaVista($vista) : Str::headline(basename($caminho, '.php')),
                    'arquivo' => $caminho,
                    'tela' => null,
                    'endereco' => null,
                    'formato' => str_starts_with($caminho, 'app/Exports/') ? 'excel' : (preg_match('/pdf/i', $caminho) ? 'pdf' : 'impressao'),
                    'tipo' => $info['status'] === 'A' ? AtualizacaoRelatorio::CRIADO : 'ajuste',
                ];
                if ($info['status'] === 'A') {
                    $relatorios[$caminho] = $dados;
                } else {
                    $relatoriosMexidos[$caminho] = $dados;
                }
            } elseif ($vista !== null && $info['status'] === 'A') {
                $telas[$caminho] = $this->conhecido(AtualizacaoTela::class, $caminho) + [
                    'nome' => $this->nomeDaVista($vista), 'endereco' => null, 'arquivo' => $caminho, 'tipo' => AtualizacaoTela::CRIADO,
                ];
            } elseif ($vista !== null && $info['status'] === 'M') {
                $telasMexidas[] = [$caminho, $vista];
            }
        }
        if (count($telasMexidas) <= self::MAX_AJUSTES) {
            foreach ($telasMexidas as [$caminho, $vista]) {
                $telas[$caminho] = $this->conhecido(AtualizacaoTela::class, $caminho) + [
                    'nome' => $this->nomeDaVista($vista), 'endereco' => null, 'arquivo' => $caminho, 'tipo' => 'ajuste',
                ];
            }
        }
        if (count($relatoriosMexidos) <= self::MAX_AJUSTES) {
            $relatorios += $relatoriosMexidos;
        }

        $saida = [];
        foreach ($telas as $dados) {
            $saida[] = ['telas', $dados];
        }
        foreach ($relatorios as $dados) {
            $saida[] = ['relatorios', $dados];
        }

        return $saida;
    }

    /** Vista de relatorio (impressao, PDF, laudo...): o nome diz, ou fica na pasta relatorios (menos as telas index). */
    private function vistaDeRelatorio(string $vista): bool
    {
        $nome = basename($vista);
        if (preg_match('/(^|-)index$/', $nome)) {
            return false;
        }

        return (bool) preg_match('/(relatorio|imprimir|impressao|laudo|extrato|pdf|print)/i', $nome)
            || (bool) preg_match('#(^|/)relatorios/#', $vista);
    }

    /**
     * Nome e endereco da tela que ja esta no controle com o mesmo arquivo.
     *
     * @param class-string<AtualizacaoTela> $modelo
     */
    private function conhecido(string $modelo, ?string $arquivo): array
    {
        if ($arquivo === null) {
            return [];
        }
        $item = $modelo::query()->where('arquivo', $arquivo)->orderByDesc('id')->first();

        return $item ? array_filter($item->only(['nome', 'endereco']), fn ($v) => $v !== null && $v !== '') : [];
    }

    /**
     * Relatorio que ja esta no controle: com o mesmo arquivo e endereco vem o nome, a tela e o
     * formato; so com o mesmo arquivo, o nome e o formato (a tela e de cada linha).
     */
    private function relatorioConhecido(?string $arquivo, ?string $endereco): array
    {
        if ($arquivo === null) {
            return [];
        }
        $base = AtualizacaoRelatorio::query()->where('arquivo', $arquivo)->orderByDesc('id');
        $mesmaTela = $endereco !== null ? (clone $base)->where('endereco', $endereco)->first() : null;
        $item = $mesmaTela ?? $base->first();
        if (!$item) {
            return [];
        }

        return array_filter($item->only($mesmaTela ? ['nome', 'tela', 'formato'] : ['nome', 'formato']), fn ($v) => $v !== null && $v !== '');
    }

    /** Corpo de um metodo do controller (Classe@metodo), como estava no commit. */
    private function corpoDoMetodo(string $hash, string $arquivo, string $acao): string
    {
        $php = $this->conteudo($hash, $arquivo);
        $metodo = Str::afterLast($acao, '@');
        if ($php === '' || !preg_match('/function\s+' . preg_quote($metodo, '/') . '\s*\(/', $php, $m, PREG_OFFSET_CAPTURE)) {
            return '';
        }
        $resto = substr($php, $m[0][1] + strlen($m[0][0]));
        $fim = preg_match('/\n\s*(public|protected|private)\s+(static\s+)?function\s/', $resto, $f, PREG_OFFSET_CAPTURE) ? $f[0][1] : strlen($resto);

        return substr($resto, 0, $fim);
    }

    /** Arquivo .blade que o metodo abre: view('pasta.tela'). */
    private function vistaDoMetodo(string $corpo): ?string
    {
        if (preg_match('/\b(?:view|View::make)\(\s*[\'"]([\w.\-\/]+)[\'"]/', $corpo, $m)) {
            return 'resources/views/' . str_replace('.', '/', $m[1]) . '.blade.php';
        }

        return null;
    }

    /** Arquivo que gera o relatorio da rota: a classe de relatorio usada no metodo (Export, PDF) que foi mexida, ou a vista. */
    private function arquivoDoRelatorio(string $corpo, array $arquivos): ?string
    {
        if ($corpo === '') {
            return null;
        }
        preg_match_all('/\b([A-Z]\w+)\b/', $corpo, $m);
        $classes = array_flip($m[1]);
        $deRelatorio = array_keys(array_filter(
            $arquivos,
            fn (array $info, string $caminho) => $info['status'] !== 'D' && preg_match(self::ARQUIVO_DE_RELATORIO, $caminho),
            ARRAY_FILTER_USE_BOTH
        ));
        foreach ($deRelatorio as $caminho) {
            if (isset($classes[basename($caminho, '.php')])) {
                return $caminho;
            }
        }
        // Um arquivo de relatorio so no pedido: e ele (o metodo pode chamar por outro nome)
        if (count($deRelatorio) === 1 && preg_match('/(pdf|excel|export|relatorio|download)/i', $corpo)) {
            return $deRelatorio[0];
        }
        if (preg_match('/\b(?:loadView|view|View::make)\(\s*[\'"]([\w.\-\/]+)[\'"]/', $corpo, $v)) {
            return 'resources/views/' . str_replace('.', '/', $v[1]) . '.blade.php';
        }

        return null;
    }

    /** @return array<int, array<string, ?string>> */
    private function sugerirBanco(array $arquivos): array
    {
        $linhas = [];
        foreach ($arquivos as $caminho => $info) {
            if ($info['status'] === 'D') {
                continue;
            }
            if (preg_match('#^database/sql/.+\.sql$#i', $caminho)) {
                $linhas = array_merge($linhas, $this->lerSql($this->conteudo($info['hash'], $caminho), $caminho));
            } elseif ($info['status'] === 'A' && preg_match('#^database/migrations/.+\.php$#', $caminho)) {
                $linhas = array_merge($linhas, $this->lerMigration($this->conteudo($info['hash'], $caminho), $caminho));
            }
        }

        return $linhas;
    }

    /**
     * Uma rota com lista de valores: o endereco de cada valor (as telas onde o relatorio aparece).
     *
     * @return array<int, array{0: string, 1: ?string}>
     */
    private function expandir(string $uri, array $wheres): array
    {
        preg_match_all('/\{(\w+)\??\}/', $uri, $m);
        foreach ($m[1] as $param) {
            $regra = (string) ($wheres[$param] ?? '');
            if (preg_match('/^[\w-]+(\|[\w-]+)+$/', $regra)) {
                $saida = [];
                foreach (explode('|', $regra) as $valor) {
                    $saida[] = [(string) preg_replace('/\{' . $param . '\??\}/', $valor, $uri), $valor];
                }

                return $saida;
            }
        }

        return [[$uri, null]];
    }

    private function nomeDaRota(string $nome, string $uri): string
    {
        $mapa = ['index' => null, 'store' => null, 'create' => 'novo', 'edit' => 'editar', 'show' => 'detalhe', 'pdf' => 'PDF', 'excel' => 'Excel'];
        $partes = [];
        foreach (array_filter(explode('.', $nome)) as $p) {
            $p = array_key_exists($p, $mapa) ? $mapa[$p] : Str::headline($p);
            if ($p) {
                $partes[] = $p;
            }
        }

        return $partes ? Str::limit(implode(' · ', $partes), 145) : Str::limit($uri, 145);
    }

    private function nomeDaVista(string $vista): string
    {
        $mapa = ['index' => null, 'form' => 'formulário', 'create' => 'novo', 'edit' => 'editar', 'show' => 'detalhe'];
        $partes = [];
        foreach (explode('/', $vista) as $p) {
            $p = array_key_exists($p, $mapa) ? $mapa[$p] : Str::headline($p);
            if ($p) {
                $partes[] = $p;
            }
        }

        return Str::limit(implode(' · ', $partes) ?: $vista, 145);
    }

    private function linhaBanco(string $acao, ?string $tabela, ?string $itens, ?string $descricao, string $arquivo): array
    {
        return [
            'acao' => $acao,
            'tabela' => $tabela !== null ? Str::limit($tabela, 64, '') : null,
            'itens' => $itens,
            'descricao' => $descricao,
            'arquivo_sql' => Str::limit($arquivo, 250, ''),
        ];
    }

    private function conteudo(string $hash, string $caminho): string
    {
        $chave = $hash . ':' . $caminho;
        if (!array_key_exists($chave, $this->lidos)) {
            try {
                $this->lidos[$chave] = $this->git(['show', $chave]);
            } catch (RuntimeException) {
                $this->lidos[$chave] = '';
            }
        }

        return $this->lidos[$chave];
    }

    protected function git(array $argumentos): string
    {
        if (!is_dir($this->pasta . '/.git')) {
            throw new RuntimeException('A pasta do sistema não tem o Git (.git), então não dá para ler os commits aqui: ' . $this->pasta);
        }
        $git = (new ExecutableFinder())->find('git', null, ['/usr/bin', '/usr/local/bin', '/opt/homebrew/bin']);
        if (!$git) {
            throw new RuntimeException('O programa git não foi encontrado neste servidor.');
        }

        // safe.directory: no servidor a pasta e do usuario do deploy e o PHP roda com outro usuario.
        $processo = new Process(array_merge([$git, '-c', 'safe.directory=' . $this->pasta, '-C', $this->pasta], $argumentos));
        $processo->setTimeout(90);
        $processo->run();

        if (!$processo->isSuccessful()) {
            throw new RuntimeException('O Git respondeu com erro: ' . Str::limit(trim($processo->getErrorOutput() ?: $processo->getOutput()), 300));
        }

        return $processo->getOutput();
    }
}
