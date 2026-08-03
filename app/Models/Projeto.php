<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Projeto extends Model
{
    use HasFactory;

    protected $table = 'projetos';

    protected $fillable = [
        'data_cadastro',
        'previsao_conclusao',
        'data_fim',
        'objeto',
        'valor_previsto',
        'fonte_recurso_id',
        'VContratacao',
        'responsavel_id',
        'VTransparencia',
        'observacao',
        'Status',
        'fase',
        'VConvenio', // <- continua fillable
    ];

protected $casts = [
    'data_cadastro'      => 'date',
    'previsao_conclusao' => 'date',
    'data_fim'           => 'date',
    'VConvenio'          => 'integer', // <- troque de 'boolean' para 'integer'
];


    /* =======================
     * Acessors & Mutators
     * ======================= */

    // Salva sempre 'S' ou 'N' no banco, aceitando várias formas do form (on/1/true/S)
  

    // Accessor auxiliar para usar como boolean no Blade (ex.: checkbox)
    public function getVConvenioBoolAttribute(): bool
    {
        return strtoupper((string)($this->attributes['VConvenio'] ?? 'N')) === 'S';
    }

    /* =======================
     * Relações
     * ======================= */

    public function fotos()
    {
        return $this->hasMany(FotoProjeto::class);
    }

    public function arquivos()
    {
        return $this->hasMany(ArquivoProjeto::class);
    }

    public function fonteRecurso()
    {
        return $this->belongsTo(FonteRecurso::class, 'fonte_recurso_id');
    }

    public function responsavel()
    {
        return $this->belongsTo(Agente::class, 'responsavel_id');
    }

    public function enderecos(): HasMany
    {
        return $this->hasMany(Endereco::class, 'projeto_id');
    }

    public function convenios(): HasMany
    {
        return $this->hasMany(Convenio::class, 'projeto_id', 'id');
    }

    public function enderecoPrincipal()
    {
        return $this->hasOne(Endereco::class, 'projeto_id')->where('principal', 1);
    }

    public function responsaveis()
    {
        return $this->hasMany(ProjetoResponsavel::class);
    }

    public function responsaveisComRelacionamentos()
    {
        return $this->responsaveis()->with(['agente:id,nome', 'tipoResponsabilidade:id,descricao,ativo']);
    }

    public function responsaveisPrincipaisVigentes()
    {
        $hoje = now()->toDateString();
        return $this->responsaveis()
            ->where('principal', true)
            ->where(function ($q) use ($hoje) {
                $q->whereNull('inicio')->orWhereDate('inicio', '<=', $hoje);
            })
            ->where(function ($q) use ($hoje) {
                $q->whereNull('fim')->orWhereDate('fim', '>=', $hoje);
            })
            ->with(['agente:id,nome','tipoResponsabilidade:id,descricao']);
    }

    public function responsaveisPorTipo(string $descricao)
    {
        return $this->responsaveis()
            ->whereHas('tipoResponsabilidade', fn($q) => $q->where('descricao', $descricao))
            ->with(['agente:id,nome','tipoResponsabilidade:id,descricao']);
    }

    public function demandas(): HasMany
    {
        return $this->hasMany(Demanda::class, 'projeto_id');
    }

    public function demandasConcluidas(): HasMany
    {
        return $this->demandas()->whereIn('status', ['concluido', 'concluida']);
    }

    public function scopeWithDemandaCounts($query)
    {
        return $query->withCount([
            'demandas',
            'demandas as demandas_concluidas_count' => function ($q) {
                $q->whereIn('status', ['concluido', 'concluida']);
            },
        ]);
    }

    public function progressPercentFromDemandas(): ?int
    {
        $total = $this->demandas_count ?? null;
        $done  = $this->demandas_concluidas_count ?? null;

        if ($total === null || $done === null) return null;
        if ($total == 0) return null;

        $pct = (int) floor(($done / max(1, $total)) * 100);
        return max(0, min(100, $pct));
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class);
    }

    public function licitacoes()
    {
        return $this->hasMany(Licitacao::class, 'projeto_id');
    }

    public function obras(): HasMany
    {
        return $this->hasMany(Obra::class, 'projeto_id', 'id');
    }
}
