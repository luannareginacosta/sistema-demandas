<?php

namespace App\Models\Atualizacoes;

use Illuminate\Database\Eloquent\Model;

/**
 * Preco de cada categoria da cobranca (modulo, tela, relatorio, api, ajuste), editavel na tela
 * de Cobranca. Os nomes e os precos de partida ficam em App\Services\Atualizacoes\Cobranca.
 */
class AtualizacaoPreco extends Model
{
    protected $table = 'sgd_atualizacao_precos';

    protected $fillable = ['chave', 'valor'];

    protected function casts(): array
    {
        return ['valor' => 'float'];
    }
}
