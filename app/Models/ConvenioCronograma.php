<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class ConvenioCronograma extends Model
{
    protected $table = 'convenio_cronogramas';

    protected $fillable = [
        'convenio_id',
        'parcela',
        'competencia',       // "AAAA-MM" (ex.: 2025-10)
        'data_prevista',
        'valor_previsto',
        'valor_executado',
        'status',            // PREVISTO | EXECUTADO | ATRASADO
        'observacao',
                'fonte'

    ];

    protected $casts = [
        'data_prevista'   => 'date',
        'valor_previsto'  => 'decimal:2',
        'valor_executado' => 'decimal:2',
    ];

    /** RELACIONAMENTOS */
    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    /** ACESSORES ÚTEIS */
    public function getSaldoParcelaAttribute(): float
    {
        return (float)$this->valor_previsto - (float)$this->valor_executado;
    }

    /** SCOPES ÚTEIS */
    public function scopeDoConvenio(Builder $q, int $convenioId): Builder
    {
        return $q->where('convenio_id', $convenioId);
    }

    public function scopeStatus(Builder $q, string|array $status): Builder
    {
        return is_array($status) ? $q->whereIn('status', $status) : $q->where('status', $status);
    }

    public function scopeCompetencia(Builder $q, ?string $comp): Builder
    {
        // espera "AAAA-MM"
        return $comp ? $q->where('competencia', $comp) : $q;
    }

    public function scopePrevistos(Builder $q): Builder
    {
        return $q->where('status', 'PREVISTO');
    }

    public function scopeExecutados(Builder $q): Builder
    {
        return $q->where('status', 'EXECUTADO');
    }

    public function scopeAtrasados(Builder $q): Builder
    {
        return $q->where('status', 'ATRASADO');
    }
}
