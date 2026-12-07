<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    DB::table('concedentes')->insert([
        ['descricao' => 'Secretaria da Fazenda', 'sigla' => 'SEFAZ', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria do Planejamento e Gestão', 'sigla' => 'SEPLAG', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Educação', 'sigla' => 'SEDUC', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Articulação Política', 'sigla' => 'SEAPO', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria das Relações Internacionais', 'sigla' => 'SRI', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Proteção Social', 'sigla' => 'SPS', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria dos Direitos Humanos', 'sigla' => 'SEDIH', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria das Mulheres', 'sigla' => 'SEM', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria dos Povos Indígenas', 'sigla' => 'SEPÍNCE', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Diversidade', 'sigla' => 'SEDIV', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Igualdade Racial', 'sigla' => 'SEIR', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Saúde', 'sigla' => 'SESA', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Segurança Pública e Defesa Social', 'sigla' => 'SSPDS', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Administração Penitenciária e Ressocialização', 'sigla' => 'SAP', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Proteção Animal', 'sigla' => 'SEPA', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Cultura', 'sigla' => 'SECULT', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria do Esporte', 'sigla' => 'SEESPORTE', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Juventude', 'sigla' => 'SEJUV', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Ciência, Tecnologia e Educação Superior', 'sigla' => 'SECITECE', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria do Turismo', 'sigla' => 'SETUR', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria do Desenvolvimento Agrário', 'sigla' => 'SDA', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Pesca e Aquicultura', 'sigla' => 'SPA', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria dos Recursos Hídricos', 'sigla' => 'SRH', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria da Infraestrutura', 'sigla' => 'SEINFRA', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria das Cidades', 'sigla' => 'SCIDADES', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria do Desenvolvimento Econômico', 'sigla' => 'SDE', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria do Trabalho', 'sigla' => 'SET', 'esfera' => 'estadual'],
        ['descricao' => 'Secretaria do Meio Ambiente e Mudança do Clima', 'sigla' => 'SEMA', 'esfera' => 'estadual'],
    ]);
}

public function down(): void
{
    DB::table('concedentes')
        ->whereIn('sigla', [
            'SEFAZ','SEPLAG','SEDUC','SEAPO','SRI','SPS','SEDIH','SEM','SEPÍNCE','SEDIV',
            'SEIR','SESA','SSPDS','SAP','SEPA','SECULT','SEESPORTE','SEJUV','SECITECE',
            'SETUR','SDA','SPA','SRH','SEINFRA','SCIDADES','SDE','SET','SEMA'
        ])->delete();
}

};
