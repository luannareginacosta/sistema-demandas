<?php

// app/Models/Municipio.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Municipio extends Model
{
    protected $fillable = ['nome','endereco','foto'];
}
