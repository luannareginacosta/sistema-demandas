<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Secretaria extends Model
{
    protected $fillable = ['nome','sigla'];

    public function setores(){
        return $this->hasMany(Setor::class);
    }
}
