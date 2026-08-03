<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Acesso extends Model
{
     protected $connection = 'acesso'; // conexão definida no config/database.php
    protected $table = 'tabacesso';

    protected $fillable = [
        'nome', 'codigo_login', 'nome_banco', 'db_user', 'db_pass', 'plano', 'status', 'validade',
    ];
}
