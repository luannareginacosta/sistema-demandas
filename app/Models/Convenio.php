<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Convenio extends Model
{
    protected $fillable = [
        'projeto_id','numero','objeto_resumido',
        'valor_global','valor_repasse','contrapartida',
        'vigencia_inicio','vigencia_fim','situacao',
        'documento_pdf','observacoes','meta','concedente_id',
    ];

    protected static function booted()
    {
        // mantém coerência do valor_global = repasse + contrapartida
        static::saving(function (self $convenio) {
            $repasse = (float) ($convenio->valor_repasse ?? 0);
            $contra  = (float) ($convenio->contrapartida ?? 0);
            $convenio->valor_global = $repasse + $contra;
        });
    }

       protected $casts = [
        'vigencia_inicio' => 'date',
        'vigencia_fim'    => 'date',
    ];

    // --- Relacionamentos básicos ---
    public function concedente()
    {
        return $this->belongsTo(Concedente::class);
    }

    public function numeracoes()
    {
        return $this->hasMany(ConvenioNumeracao::class);
    }

    public function projeto()
    {
        return $this->belongsTo(Projeto::class, 'projeto_id');
    }

    // --- NOVO: relação de aditivos ---
    public function aditivos()
    {
        return $this->hasMany(ConvenioAditivo::class)->orderBy('data_assinatura');
    }

    // --- Atributos “efetivos” (convênio + aditivos VIGENTES) ---

    public function getValorRepasseEfetivoAttribute(): float
    {
        $base = (float) $this->valor_repasse;
        $add  = (float) $this->aditivos()
            ->where('status', 'VIGENTE')
            ->sum('acrescimo_repasse');
        return $base + $add;
    }

    public function getContrapartidaEfetivaAttribute(): float
    {
        $base = (float) $this->contrapartida;
        $add  = (float) $this->aditivos()
            ->where('status', 'VIGENTE')
            ->sum('acrescimo_contrapartida');
        return $base + $add;
    }

    public function getValorGlobalEfetivoAttribute(): float
    {
        $base = (float) $this->valor_global; // já repasse+contrapartida no saving()
        $add  = (float) $this->aditivos()
            ->where('status', 'VIGENTE')
            ->sum('acrescimo_global');
        return $base + $add;
    }

    public function getVigenciaFimEfetivaAttribute(): ?string
    {
        $ultimo = $this->aditivos()
            ->where('status','VIGENTE')
            ->whereNotNull('novo_vigencia_fim')
            ->orderByDesc('novo_vigencia_fim')
            ->first();

        return $ultimo?->novo_vigencia_fim ?? $this->vigencia_fim;
    }

    // helper para exibir "SIGLA – Órgão"
    public function getConcedenteRotuloAttribute(): ?string
    {
        if (!$this->relationLoaded('concedente') && $this->concedente_id) {
            $this->load('concedente');
        }
        return $this->concedente
            ? trim(($this->concedente->sigla ? "{$this->concedente->sigla} – " : '') . $this->concedente->descricao)
            : null;
    }
        public function contas(): HasMany
    {
        // FK é convenio_id na tabela contas_bancarias
        return $this->hasMany(ContaBancaria::class, 'convenio_id');
    }

    public function financeiro()
{
    return $this->hasMany(ConvenioFinanceiro::class)->orderBy('data');
}

 public function cronogramas()
    {
        return $this->hasMany(ConvenioCronograma::class, 'convenio_id');
    }
public function links()
{
    return $this->hasMany(\App\Models\LicitacaoLink::class, 'convenio_id');
}
}
