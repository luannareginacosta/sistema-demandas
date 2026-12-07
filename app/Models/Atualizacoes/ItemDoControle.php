<?php

namespace App\Models\Atualizacoes;

use Illuminate\Support\Str;

/**
 * Tela ou relatorio de um registro do Controle de atualizacoes. O arquivo (ou, sem arquivo, o
 * nome) identifica a tela ou o relatorio: conta um por arquivo e diz se um ajuste foi num item
 * novo (criado do zero no controle) ou velho (que ja existia).
 *
 * A classe que usa define CRIADO: o tipo "criado do zero" da tabela (nova ou novo).
 */
trait ItemDoControle
{
    public function chave(): string
    {
        $arquivo = trim((string) $this->arquivo);

        return $arquivo !== ''
            ? 'arquivo:' . Str::lower($arquivo)
            : 'nome:' . Str::lower(Str::ascii(trim((string) $this->nome)));
    }

    /**
     * Itens criados do zero no controle: chave => data do primeiro registro que criou.
     *
     * @return array<string, string>
     */
    public static function criadosNoControle(): array
    {
        $saida = [];
        foreach (static::query()->where('tipo', static::CRIADO)->with('atualizacao:id,feito_em')->get() as $item) {
            $data = $item->atualizacao?->feito_em?->toDateString();
            $chave = $item->chave();
            if ($data && (!isset($saida[$chave]) || $data < $saida[$chave])) {
                $saida[$chave] = $data;
            }
        }

        return $saida;
    }

    /** Data em que o item foi criado do zero no controle (item novo), ou null quando ja existia (item velho). */
    public function criadoEm(array $criados): ?string
    {
        $data = $criados[$this->chave()] ?? null;
        $deste = $this->atualizacao?->feito_em?->toDateString();

        return $data && (!$deste || $data <= $deste) ? $data : null;
    }
}
