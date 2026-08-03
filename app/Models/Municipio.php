<?php

// app/Models/Municipio.php
namespace App\Models;

use App\Traits\BelongsToCliente;
use Illuminate\Database\Eloquent\Model;

class Municipio extends Model
{
    use BelongsToCliente;

    protected $fillable = ['nome','endereco','foto','cliente_id'];
}
