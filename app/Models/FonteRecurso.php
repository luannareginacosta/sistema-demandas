<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FonteRecurso extends Model
{
    use HasFactory;

    protected $table = 'fonte_recurso';

    protected $fillable = [
        'codigo',
        'descricao',
        'tipo',
    ];
}
