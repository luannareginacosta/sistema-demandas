<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

return new class extends Migration {
  public function up(): void
  {
    $convenioId = DB::table('convenios')->value('id');
    if (!$convenioId) return;

    $now = Carbon::now();

    DB::table('convenio_financeiros')->insert([
      ['convenio_id'=>$convenioId,'tipo'=>'EMPENHO',   'data'=>'2025-09-20','valor'=>300000,'fonte_recurso'=>'Tesouro','documento'=>'NE 123','observacao'=>null,'created_at'=>$now,'updated_at'=>$now],
      ['convenio_id'=>$convenioId,'tipo'=>'LIQUIDACAO','data'=>'2025-09-28','valor'=>150000,'fonte_recurso'=>null,     'documento'=>'NL 456','observacao'=>null,'created_at'=>$now,'updated_at'=>$now],
      ['convenio_id'=>$convenioId,'tipo'=>'PAGAMENTO', 'data'=>'2025-10-05','valor'=>120000,'fonte_recurso'=>null,     'documento'=>'OB 789','observacao'=>null,'created_at'=>$now,'updated_at'=>$now],
    ]);
  }

  public function down(): void
  {
    DB::table('convenio_financeiros')->whereIn('documento', ['NE 123','NL 456','OB 789'])->delete();
  }
};
