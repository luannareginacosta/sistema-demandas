<?php
namespace App\Models;

use App\Traits\BelongsToCliente;
use Illuminate\Database\Eloquent\Model;

class Secretaria extends Model
{
    use BelongsToCliente;

    protected $fillable = ['nome','sigla', 'cliente_id'];

    public function setores(){
        return $this->hasMany(Setor::class);
    }
}
