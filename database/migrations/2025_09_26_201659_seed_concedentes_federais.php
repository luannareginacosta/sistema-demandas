<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    DB::table('concedentes')->insert([
        ['descricao' => 'Ministério da Agricultura e Pecuária', 'sigla' => 'MAPA', 'esfera' => 'federal'],
        ['descricao' => 'Ministério das Cidades', 'sigla' => 'MCID', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Ciência, Tecnologia e Inovação', 'sigla' => 'MCTI', 'esfera' => 'federal'],
        ['descricao' => 'Ministério das Comunicações', 'sigla' => 'MCom', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Cultura', 'sigla' => 'MinC', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Defesa', 'sigla' => 'MD', 'esfera' => 'federal'],
        ['descricao' => 'Ministério do Desenvolvimento Agrário e Agricultura Familiar', 'sigla' => 'MDA', 'esfera' => 'federal'],
        ['descricao' => 'Ministério do Desenvolvimento e Assistência Social, Família e Combate à Fome', 'sigla' => 'MDS', 'esfera' => 'federal'],
        ['descricao' => 'Ministério do Desenvolvimento, Indústria, Comércio e Serviços', 'sigla' => 'MDIC', 'esfera' => 'federal'],
        ['descricao' => 'Ministério dos Direitos Humanos e da Cidadania', 'sigla' => 'MDHC', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Educação', 'sigla' => 'MEC', 'esfera' => 'federal'],
        ['descricao' => 'Ministério do Empreendedorismo, da Microempresa e da Empresa de Pequeno Porte', 'sigla' => 'MEMPE', 'esfera' => 'federal'],
        ['descricao' => 'Ministério do Esporte', 'sigla' => 'MEsp', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Fazenda', 'sigla' => 'MF', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Gestão e da Inovação em Serviços Públicos', 'sigla' => 'MGI', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Igualdade Racial', 'sigla' => 'MIR', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Integração e do Desenvolvimento Regional', 'sigla' => 'MIDR', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Justiça e Segurança Pública', 'sigla' => 'MJSP', 'esfera' => 'federal'],
        ['descricao' => 'Ministério do Meio Ambiente e Mudança do Clima', 'sigla' => 'MMA', 'esfera' => 'federal'],
        ['descricao' => 'Ministério de Minas e Energia', 'sigla' => 'MME', 'esfera' => 'federal'],
        ['descricao' => 'Ministério das Mulheres', 'sigla' => 'MMulheres', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Pesca e Aquicultura', 'sigla' => 'MPA', 'esfera' => 'federal'],
        ['descricao' => 'Ministério do Planejamento e Orçamento', 'sigla' => 'MPO', 'esfera' => 'federal'],
        ['descricao' => 'Ministério dos Portos e Aeroportos', 'sigla' => 'MPOR', 'esfera' => 'federal'],
        ['descricao' => 'Ministério dos Povos Indígenas', 'sigla' => 'MPI', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Previdência Social', 'sigla' => 'MPS', 'esfera' => 'federal'],
        ['descricao' => 'Ministério das Relações Exteriores', 'sigla' => 'MRE', 'esfera' => 'federal'],
        ['descricao' => 'Ministério da Saúde', 'sigla' => 'MS', 'esfera' => 'federal'],
        ['descricao' => 'Ministério do Trabalho e Emprego', 'sigla' => 'MTE', 'esfera' => 'federal'],
        ['descricao' => 'Ministério dos Transportes', 'sigla' => 'MT', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Comunicação Social da Presidência da República', 'sigla' => 'SECOM', 'esfera' => 'federal'],
        ['descricao' => 'Secretária-geral da Presidência da República', 'sigla' => 'SGPR', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Relações Institucionais da Presidência da República', 'sigla' => 'SRI', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Executiva – Ministério da Saúde', 'sigla' => 'SE/MS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Atenção Primária à Saúde – Ministério da Saúde', 'sigla' => 'SAPS/MS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Atenção Especializada à Saúde – Ministério da Saúde', 'sigla' => 'SAES/MS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Ciência, Tecnologia, Inovação e Complexo Econômico-Industrial da Saúde – Ministério da Saúde', 'sigla' => 'SCTIE/MS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Vigilância em Saúde e Ambiente – Ministério da Saúde', 'sigla' => 'SVSA/MS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Saúde Indígena – Ministério da Saúde', 'sigla' => 'SESAI/MS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Gestão do Trabalho e da Educação na Saúde – Ministério da Saúde', 'sigla' => 'SGTES/MS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Informação e Saúde Digital – Ministério da Saúde', 'sigla' => 'SEIDIGI/MS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Nacional de Proteção e Defesa Civil – MIDR', 'sigla' => 'SEDEC/MIDR', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Nacional de Segurança Hídrica – MIDR', 'sigla' => 'SNSH/MIDR', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Nacional de Políticas de Desenvolvimento Regional e Territorial – MIDR', 'sigla' => 'SDPR/MIDR', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Nacional de Fundos e Instrumentos Financeiros – MIDR', 'sigla' => 'SFI/MIDR', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria-Executiva – MDS', 'sigla' => 'SE/MDS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Nacional de Renda de Cidadania – MDS', 'sigla' => 'SENARC/MDS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Nacional de Assistência Social – MDS', 'sigla' => 'SNAS/MDS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Avaliação e Gestão da Informação – MDS', 'sigla' => 'SAGI/MDS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Nacional para Promoção do Desenvolvimento Humano – MDS', 'sigla' => 'SNPDH/MDS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria Nacional de Segurança Alimentar e Nutricional – MDS', 'sigla' => 'SESAN/MDS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Inclusão Produtiva – MDS', 'sigla' => 'SIP/MDS', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Fomento e Incentivo à Cultura – MinC', 'sigla' => 'SEFIC/MinC', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Políticas Culturais – MinC', 'sigla' => 'SPC/MinC', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria da Cidadania Cultural – MinC', 'sigla' => 'SCC/MinC', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria do Audiovisual – MinC', 'sigla' => 'SAV/MinC', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Identidade e Diversidade Cultural – MinC', 'sigla' => 'SID/MinC', 'esfera' => 'federal'],
        ['descricao' => 'Secretaria de Articulação Institucional – MinC', 'sigla' => 'SAI/MinC', 'esfera' => 'federal'],
    ]);
}

public function down(): void
{
    DB::table('concedentes')->where('esfera', 'federal')->delete();
}

};
