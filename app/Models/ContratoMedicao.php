<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ContratoMedicao extends Model
{
    use HasFactory;

    protected $table = 'contrato_medicoes';

    protected $fillable = [
        'contrato_id',
        'numero',
        'periodo',
        'valor_medido',
        'nota_fiscal',
        'data_pagamento',
    ];

    protected $casts = [
        'valor_medido'  => 'decimal:2',
        'data_pagamento'=> 'date',
    ];

    /** RELACIONAMENTOS **/
    public function contrato()
    {
        return $this->belongsTo(Contrato::class);
    }
}
