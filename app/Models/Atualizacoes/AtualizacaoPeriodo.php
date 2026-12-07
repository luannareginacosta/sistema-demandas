<?php

namespace App\Models\Atualizacoes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Periodo da cobranca ja fechado (pago). Guarda o total, o valor e a data do pagamento, as
 * linhas da cobranca (itens) e a tabela de precos da epoca: mudar o preco depois nao muda o que
 * ja foi pago. Os registros do periodo (periodo_id) nao entram em outra cobranca.
 *
 * O periodo sem itens e o que foi pago antes da cobranca pelo sistema (ate 14/11/2026): guarda
 * so quais registros entraram.
 */
class AtualizacaoPeriodo extends Model
{
    protected $table = 'sgd_atualizacao_periodos';

    protected $fillable = ['inicio', 'fim', 'total', 'valor_pago', 'pago_em', 'observacao', 'itens', 'precos', 'user_id'];

    protected function casts(): array
    {
        return [
            'inicio' => 'date',
            'fim' => 'date',
            'pago_em' => 'date',
            'total' => 'float',
            'valor_pago' => 'float',
            'itens' => 'array',
            'precos' => 'array',
        ];
    }

    public function registros(): HasMany
    {
        return $this->hasMany(Atualizacao::class, 'periodo_id');
    }

    /** "15/11 a 15/12/2026" ou, sem inicio, "Até 14/11/2026". */
    public function rotulo(): string
    {
        if (!$this->inicio) {
            return 'Até ' . $this->fim->format('d/m/Y');
        }
        $formato = $this->inicio->year === $this->fim->year ? 'd/m' : 'd/m/Y';

        return $this->inicio->format($formato) . ' a ' . $this->fim->format('d/m/Y');
    }

    /** Pago antes da cobranca pelo sistema: so a lista do que entrou, sem valores. */
    public function antesDoSistema(): bool
    {
        return $this->itens === null;
    }
}
