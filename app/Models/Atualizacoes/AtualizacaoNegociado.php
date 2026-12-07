<?php

namespace App\Models\Atualizacoes;

use Illuminate\Database\Eloquent\Model;

/**
 * Valor negociado de um item da cobranca (periodo aberto). Vazio = cobra o valor da tabela;
 * 0 = nao cobra. pago_dia: o item foi pago a parte, no dia (nao entra no que falta receber). A chave identifica o item (registro, categoria, o que foi feito e onde aparece).
 * Quando o periodo fecha, o negociado fica guardado nas linhas do periodo pago.
 */
class AtualizacaoNegociado extends Model
{
    protected $table = 'sgd_atualizacao_negociados';

    protected $fillable = ['chave', 'atualizacao_id', 'valor', 'pago_dia', 'user_id'];

    protected function casts(): array
    {
        return ['valor' => 'float', 'pago_dia' => 'date'];
    }
}
