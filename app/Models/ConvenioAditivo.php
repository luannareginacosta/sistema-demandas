<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConvenioAditivo extends Model
{
    protected $table = 'convenio_aditivos';

    protected $fillable = [
        'convenio_id',
        'numero',
        'data_assinatura',
        'tipo',          // PRORROGACAO | VALOR | REMANEJAMENTO | OUTRO
        'status',        // RASCUNHO | VIGENTE | REVOGADO
        'novo_vigencia_inicio',
        'novo_vigencia_fim',
        'acrescimo_repasse',
        'acrescimo_contrapartida',
        'acrescimo_global', // calculado no saving()
        'documento_pdf',
        'justificativa',
    ];

    protected $casts = [
        'data_assinatura'       => 'date',
        'novo_vigencia_inicio'  => 'date',
        'novo_vigencia_fim'     => 'date',
        'acrescimo_repasse'       => 'decimal:2',
        'acrescimo_contrapartida' => 'decimal:2',
        'acrescimo_global'        => 'decimal:2',
    ];

    protected static function booted()
    {
        static::saving(function (self $ad) {
            $repasse = (float) ($ad->acrescimo_repasse ?? 0);
            $contra  = (float) ($ad->acrescimo_contrapartida ?? 0);
            $ad->acrescimo_global = $repasse + $contra;
        });
    }

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    /** Conveniência: este aditivo altera prazos? */
    public function alteraVigencia(): bool
    {
        return !empty($this->novo_vigencia_inicio) || !empty($this->novo_vigencia_fim);
    }

    /** Conveniência: este aditivo altera valores? */
    public function alteraValor(): bool
    {
        return (float) $this->acrescimo_global !== 0.0;
    }
}
