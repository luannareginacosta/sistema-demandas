<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
    {
        // Verifica se existe ao menos 1 convênio para amarrar os aditivos
        $convenioId = DB::table('convenios')->value('id');
        if (!$convenioId) {
            // Sem convênio, aborta o seed (evita violar FK)
            return;
        }

        $now = Carbon::now();

        DB::transaction(function () use ($convenioId, $now) {
            // 1) Prorrogação de vigência (sem mexer em valores)
            DB::table('convenio_aditivos')->insert([
                'convenio_id'           => $convenioId,
                'numero'                => '1º Termo Aditivo',
                'data_assinatura'       => '2025-10-01',
                'tipo'                  => 'PRORROGACAO',   // PRORROGACAO|VALOR|REMANEJAMENTO|OUTRO
                'status'                => 'VIGENTE',       // VIGENTE|RASCUNHO|REVOGADO
                'novo_vigencia_inicio'  => '2025-10-02',
                'novo_vigencia_fim'     => '2026-04-30',
                'acrescimo_repasse'     => 0.00,
                'acrescimo_contrapartida'=> 0.00,
                'acrescimo_global'      => 0.00,            // (calculado no Model quando salvar via Eloquent; aqui é direto no DB)
                'documento_pdf'         => null,
                'justificativa'         => 'Prorrogação de prazo para conclusão das metas.',
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);

            // 2) Acréscimo de valor (repasse + contrapartida)
            DB::table('convenio_aditivos')->insert([
                'convenio_id'           => $convenioId,
                'numero'                => '2º Termo Aditivo',
                'data_assinatura'       => '2025-10-10',
                'tipo'                  => 'VALOR',
                'status'                => 'VIGENTE',
                'novo_vigencia_inicio'  => null,
                'novo_vigencia_fim'     => null,
                'acrescimo_repasse'     => 100000.00,
                'acrescimo_contrapartida'=> 25000.00,
                'acrescimo_global'      => 125000.00,       // repasse + contrapartida
                'documento_pdf'         => 'aditivos/2o_termo.pdf',
                'justificativa'         => 'Ajuste de valores para adequação do cronograma físico-financeiro.',
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);

            // 3) Remanejamento (sem alterar global; apenas exemplo de tipo)
            DB::table('convenio_aditivos')->insert([
                'convenio_id'           => $convenioId,
                'numero'                => '3º Termo Aditivo',
                'data_assinatura'       => '2025-10-15',
                'tipo'                  => 'REMANEJAMENTO',
                'status'                => 'RASCUNHO',
                'novo_vigencia_inicio'  => null,
                'novo_vigencia_fim'     => null,
                'acrescimo_repasse'     => 0.00,
                'acrescimo_contrapartida'=> 0.00,
                'acrescimo_global'      => 0.00,
                'documento_pdf'         => null,
                'justificativa'         => 'Remanejamento entre metas sem alterar o valor global.',
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
        });
    }

    public function down(): void
    {
        // Apaga apenas os registros seedados por esta migration
        DB::table('convenio_aditivos')
            ->whereIn('numero', ['1º Termo Aditivo', '2º Termo Aditivo', '3º Termo Aditivo'])
            ->delete();
    }
};
