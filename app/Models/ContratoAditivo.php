<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ConvenioAditivo extends Model
{
    use HasFactory;

    protected $table = 'convenio_aditivos';

    protected $fillable = [
        'convenio_id',
        'numero',
        'data_assinatura',
        'tipo',                     // PRORROGACAO | VALOR | REMANEJAMENTO | OUTRO
        'status',                   // RASCUNHO | VIGENTE | REVOGADO
        'novo_vigencia_inicio',
        'novo_vigencia_fim',
        'acrescimo_repasse',
        'acrescimo_contrapartida',
        'acrescimo_global',
        'documento_pdf',
        'justificativa',
    ];

    protected $casts = [
        'data_assinatura'        => 'date',
        'novo_vigencia_inicio'   => 'date',
        'novo_vigencia_fim'      => 'date',
        'acrescimo_repasse'      => 'decimal:2',
        'acrescimo_contrapartida'=> 'decimal:2',
        'acrescimo_global'       => 'decimal:2',
    ];

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }
}
