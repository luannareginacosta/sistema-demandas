<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemandaHistorico extends Model
{
    protected $table = 'demanda_historicos';

    protected $fillable = ['demanda_id','user_id','acao','obs','destinatario_id'];

    public function demanda()
    {
        return $this->belongsTo(Demanda::class, 'demanda_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function destinatario()
{
    return $this->belongsTo(User::class, 'destinatario_id');
}
}
