<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemandaArquivo extends Model
{
    protected $table = 'demanda_arquivos';
    protected $fillable = ['demanda_id','path','nome_original','user_id'];

    public function demanda()
    {
        return $this->belongsTo(Demanda::class, 'demanda_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
