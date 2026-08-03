<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Concedente extends Model
{
    use HasFactory;

protected $fillable = ['descricao', 'sigla', 'esfera'];

    public function convenios()
    {
        return $this->hasMany(Convenio::class);
    }
}
