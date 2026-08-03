<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ConvenioFinanceiro extends Model
{
    use HasFactory;

    protected $table = 'convenio_financeiros';

    protected $fillable = [
        'convenio_id',
        'conta_bancaria_id',
        'tipo',              // ENTRADA | SAIDA
        'data',
        'valor',
        'fonte_recurso',
        'documento',
        'comprovante_pdf',   // <- novo campo
        'observacao',
        'fonte'
    ];

    protected $casts = [
        'data'  => 'date',
        'valor' => 'decimal:2',
    ];

    // Se quiser expor a URL completa do arquivo no JSON/array
    protected $appends = ['comprovante_url'];

    /*--------------------------
     | Relacionamentos
     *-------------------------*/
    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    public function conta()
    {
        return $this->belongsTo(ContaBancaria::class, 'conta_bancaria_id');
    }

    /*--------------------------
     | Accessors / Helpers
     *-------------------------*/

    /*--------------------------
     | Escopos úteis (opcional)
     *-------------------------*/
    public function scopeEntradas($q)
    {
        return $q->where('tipo', 'ENTRADA');
    }

    public function scopeSaidas($q)
    {
        return $q->where('tipo', 'SAIDA');
    }
}
