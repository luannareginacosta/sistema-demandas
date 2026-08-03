<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConvenioNumeracao extends Model
{
   protected $table = 'convenio_numeracoes';

    protected $fillable = [
        'convenio_id', 'numero', 'descricao',
    ];

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }
}
