<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

return new class extends Migration {
  public function up(): void
  {
    $id = DB::table('convenios')->value('id'); if(!$id) return;
    $now = Carbon::now();
    DB::table('convenio_cronogramas')->insert([
      ['convenio_id'=>$id,'parcela'=>1,'competencia'=>'2025-10','data_prevista'=>'2025-10-15','valor_previsto'=>200000,'valor_executado'=>120000,'status'=>'EXECUTADO','created_at'=>$now,'updated_at'=>$now],
      ['convenio_id'=>$id,'parcela'=>2,'competencia'=>'2025-11','data_prevista'=>'2025-11-15','valor_previsto'=>150000,'valor_executado'=>0,'status'=>'PREVISTO','created_at'=>$now,'updated_at'=>$now],
      ['convenio_id'=>$id,'parcela'=>3,'competencia'=>'2025-12','data_prevista'=>'2025-12-15','valor_previsto'=>100000,'valor_executado'=>0,'status'=>'PREVISTO','created_at'=>$now,'updated_at'=>$now],
    ]);
  }
  public function down(): void
  {
    DB::table('convenio_cronogramas')->whereIn('parcela',[1,2,3])->delete();
  }
};
