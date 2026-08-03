<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contrato extends Model
{
    protected $table = 'contratos';

    protected $fillable = [
        'licitacao_id',
        'obra_id',
        'numero',
        'tipo_info',
        'tipo_execucao',
        'valor_total',
        'data_inicio',
        'data_fim',
        'prazo_dias',
        'status',
    ];

    protected $casts = [
        'data_inicio' => 'date',
        'data_fim'    => 'date',
        'valor_total' => 'decimal:2',
    ];

    // ================= RELACIONAMENTOS =================

    public function licitacao()
    {
        return $this->belongsTo(Licitacao::class);
    }

    public function obra()
    {
        return $this->belongsTo(Obra::class);
    }

    // ================= ACESSORES E HELPERS =================

    public function getDuracaoDiasAttribute(): ?int
    {
        if ($this->data_inicio && $this->data_fim) {
            return $this->data_inicio->diffInDays($this->data_fim);
        }
        return $this->prazo_dias;
    }

    public function getSituacaoBadgeAttribute(): string
    {
        return match($this->status) {
            'ativo'      => '<span class="badge bg-success-subtle text-success border">Ativo</span>',
            'suspenso'   => '<span class="badge bg-warning-subtle text-warning border">Suspenso</span>',
            'encerrado'  => '<span class="badge bg-secondary-subtle text-secondary border">Encerrado</span>',
            'distratado' => '<span class="badge bg-danger-subtle text-danger border">Distratado</span>',
            default      => '<span class="badge bg-light text-body border">—</span>',
        };
    }

    public function getTipoExecucaoLabelAttribute(): string
    {
        return $this->tipo_execucao === 'completa'
            ? 'Completa (com planilha e cronograma)'
            : 'Simplificada (por medição / % execução)';
    }

    public function getTipoInfoLabelAttribute(): string
    {
        return ucfirst($this->tipo_info);
    }

    // ================= SCOPES =================

    public function scopeAtivos($q)
    {
        return $q->where('status', 'ativo');
    }

    public function scopePorTipo($q, string $tipo)
    {
        return $q->where('tipo_info', $tipo);
    }

    public function scopePorExecucao($q, string $modo)
    {
        return $q->where('tipo_execucao', $modo);
    }
}
