<?php

namespace App\Models\Atualizacoes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Controle de atualizacoes do SGD: um registro por atividade, nos tipos da cobranca:
 *
 * - Modulo grande: area nova do sistema; cada tela nova dele conta como modulo.
 * - Implementacao: tela nova, algo novo numa tela ou relatorio, relatorio novo ou tabela nova.
 * - Pequeno ajuste: mudou o que ja existia (ajuste no banco tambem e ajuste).
 * - Erro corrigido: o que tinha errado e foi corrigido.
 *
 * As telas (nova so quando criada do zero), os relatorios (uma linha por tela onde aparece) e as
 * mudancas no banco ficam nas tabelas filhas, para serem contados e cobrados
 * (App\Services\Atualizacoes\Cobranca). periodo_id: o periodo da cobranca em que ja foi pago.
 * Tabelas: database/sql/2026-11-23-controle-atualizacoes.sql (sem migrate).
 */
class Atualizacao extends Model
{
    public const TIPOS = [
        'modulo' => [
            'rotulo' => 'Módulo grande', 'plural' => 'Módulos grandes', 'curto' => 'Módulo',
            'cor' => 'roxo', 'icone' => 'ri-stack-line',
            'ajuda' => 'Área nova do sistema: cada tela nova dele conta como módulo',
            'dica' => 'áreas novas do sistema',
        ],
        'implementacao' => [
            'rotulo' => 'Implementação', 'plural' => 'Implementações', 'curto' => 'Implementação',
            'cor' => 'azul', 'icone' => 'ri-sparkling-2-line',
            'ajuda' => 'Tela nova, algo novo numa tela, relatório novo ou tabela nova',
            'dica' => 'telas, relatórios e tabelas novas',
        ],
        'ajuste' => [
            'rotulo' => 'Pequeno ajuste', 'plural' => 'Pequenos ajustes', 'curto' => 'Ajuste',
            'cor' => 'laranja', 'icone' => 'ri-tools-line',
            'ajuda' => 'Mudou o que já existia (ajuste no banco também é ajuste)',
            'dica' => 'no que já existia',
        ],
        'erro' => [
            'rotulo' => 'Erro corrigido', 'plural' => 'Erros corrigidos', 'curto' => 'Erro',
            'cor' => 'vermelho', 'icone' => 'ri-bug-line',
            'ajuda' => 'O que tinha errado e foi corrigido',
            'dica' => 'o que tinha errado e foi corrigido',
        ],
    ];

    public const SITUACOES = [
        'desenvolvimento' => ['rotulo' => 'Em desenvolvimento', 'cor' => 'cinza'],
        'teste' => ['rotulo' => 'Em teste', 'cor' => 'amarelo'],
        'no_ar' => ['rotulo' => 'No ar', 'cor' => 'verde'],
    ];

    public const AREAS = [
        'inicio' => 'Tela Início',
        'dashboard' => 'Dashboard',
        'demandas' => 'Demandas',
        'cadastros' => 'Cadastros (setores, secretarias, solicitantes, categorias)',
        'relatorios' => 'Relatórios',
        'mapa' => 'Mapa das demandas',
        'chat' => 'Chat',
        'notificacoes' => 'Notificações',
        'visual' => 'Visual e navegação',
        'acesso' => 'Acesso e usuários',
        'administracao' => 'Administração',
        'servidor' => 'Servidor e deploy',
        'outros' => 'Outros',
    ];

    protected $table = 'sgd_atualizacoes';

    protected $fillable = [
        'feito_em',
        'tipo',
        'erro',
        'area',
        'titulo',
        'descricao',
        'situacao',
        'autor',
        'origem',
        'conferido',
        'user_id',
        'periodo_id',
    ];

    protected static function booted(): void
    {
        // A coluna erro acompanha o tipo (Erro corrigido), para quem ler a tabela direto.
        static::saving(function (Atualizacao $a) {
            $a->erro = $a->tipo === 'erro';
        });
    }

    protected function casts(): array
    {
        return [
            'feito_em' => 'date',
            'erro' => 'boolean',
            'conferido' => 'boolean',
        ];
    }

    public function telas(): HasMany
    {
        return $this->hasMany(AtualizacaoTela::class, 'atualizacao_id')->orderBy('id');
    }

    public function relatorios(): HasMany
    {
        return $this->hasMany(AtualizacaoRelatorio::class, 'atualizacao_id')->orderBy('id');
    }

    public function banco(): HasMany
    {
        return $this->hasMany(AtualizacaoBanco::class, 'atualizacao_id')->orderBy('id');
    }

    public function commits(): HasMany
    {
        return $this->hasMany(AtualizacaoCommit::class, 'atualizacao_id')->orderBy('feito_em');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Periodo da cobranca em que este registro ja foi pago (vazio = ainda nao foi pago). */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(AtualizacaoPeriodo::class, 'periodo_id');
    }

    /**
     * Filtros da tela (os mesmos para as abas e para o relatorio impresso).
     * O tipo (modulo, implementacao, ajuste, erro) fica de fora daqui: ele so filtra a lista de registros.
     */
    public function scopeFiltrar(Builder $query, array $f): Builder
    {
        if (!empty($f['ano'])) {
            $query->whereYear('feito_em', (int) $f['ano']);
        }
        if (!empty($f['mes'])) {
            $query->whereMonth('feito_em', (int) $f['mes']);
        }
        if (!empty($f['area'])) {
            $query->where('area', $f['area']);
        }
        if (!empty($f['situacao'])) {
            $query->where('situacao', $f['situacao']);
        }
        if (($f['conferir'] ?? '') === '1') {
            $query->where('conferido', false);
        }
        if (!empty($f['busca'])) {
            $termo = '%' . trim($f['busca']) . '%';
            $query->where(function (Builder $q) use ($termo) {
                $q->where('titulo', 'like', $termo)
                    ->orWhere('descricao', 'like', $termo)
                    ->orWhere('autor', 'like', $termo)
                    ->orWhereHas('telas', fn (Builder $t) => $t->where('nome', 'like', $termo)->orWhere('endereco', 'like', $termo)->orWhere('arquivo', 'like', $termo))
                    ->orWhereHas('relatorios', fn (Builder $r) => $r->where('nome', 'like', $termo)->orWhere('tela', 'like', $termo)->orWhere('arquivo', 'like', $termo))
                    ->orWhereHas('banco', fn (Builder $b) => $b->where('tabela', 'like', $termo)->orWhere('itens', 'like', $termo))
                    ->orWhereHas('commits', fn (Builder $c) => $c->where('hash', 'like', trim(str_replace('%', '', $termo)) . '%'));
            });
        }

        return $query;
    }

    public function rotuloTipo(): string
    {
        return self::TIPOS[$this->tipo]['rotulo'] ?? $this->tipo;
    }

    public function corTipo(): string
    {
        return self::TIPOS[$this->tipo]['cor'] ?? 'cinza';
    }

    public function rotuloCurto(): string
    {
        return self::TIPOS[$this->tipo]['curto'] ?? $this->tipo;
    }

    public function iconeTipo(): ?string
    {
        return self::TIPOS[$this->tipo]['icone'] ?? null;
    }

    public function rotuloArea(): string
    {
        return self::AREAS[$this->area] ?? $this->area;
    }

    public function rotuloSituacao(): string
    {
        return self::SITUACOES[$this->situacao]['rotulo'] ?? $this->situacao;
    }

    public function corSituacao(): string
    {
        return self::SITUACOES[$this->situacao]['cor'] ?? 'cinza';
    }
}
