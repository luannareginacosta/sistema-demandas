> Trazido do SGF em 07/12/2026 e adaptado para o SGDemandas (tabelas `sgd_`, demandas no lugar de UCs, cobrança a partir de 07/12/2026).

# Controle de Atualizações

Área administrativa (só perfil **Master**, `VTipoUser = A`) em `/admin/atualizacoes`, no menu **Administração → Controle de Atualizações**. Registra cada atividade feita no SGD nos tipos da cobrança (módulo grande, implementação, pequeno ajuste ou erro corrigido), as telas, os relatórios e as mudanças no banco de dados, e calcula a **cobrança** do dia 15 ao dia 15.

## Instalação

1. Rodar no banco o `database/sql/2026-11-23-controle-atualizacoes.sql` (sem migrate). Ele só mexe nas tabelas do próprio controle (cria as que faltam e as colunas novas), já traz os registros de outubro e novembro de 2026 ligados aos commits, a tabela de preços e o período pago até 14/11/2026. Pode rodar de novo sem duplicar.
2. Subir o código. A área é registrada pelo `App\Providers\AtualizacoesServiceProvider` (em `bootstrap/providers.php`), com as rotas em `routes/atualizacoes.php`. Para desligar a área inteira, basta tirar o provider de `bootstrap/providers.php`.

Sem as tabelas (ou sem as colunas novas), a tela avisa qual SQL rodar e não quebra nada.

## O que é cada coisa (tipos da cobrança, 26/11/2026)

| Item | Regra |
| --- | --- |
| **Módulo grande** | Área nova do sistema (ex.: Energia Solar, Conferência, o próprio Controle). Cada tela nova dele conta como módulo. |
| **Implementação** | Tela nova, algo novo numa tela ou relatório que já existia (filtro, seção, botão), relatório novo ou tabela nova. |
| **Pequeno ajuste** | Mudou o que já existia. Ajuste no banco (coluna, índice, dados) também é ajuste. Tarefa em série (a mesma coisa em várias telas, como o padrão visual) é um ajuste só. |
| **Erro corrigido** | O que tinha errado e foi corrigido. |
| **Telas** | **Criada do zero** só quando a tela não existia, uma vez por tela (a mesma tela com abas ou com vários tipos, ex.: `/listagem/{tipo}`, é uma só). **Algo novo na tela**: entrou uma coisa nova numa tela que já existia. **Ajuste**: mudou o que já existia. |
| **Relatórios** | **Uma linha por tela onde aparece**: o mesmo relatório em 5 telas são 5 linhas e conta 5. O arquivo diz qual é o relatório (as linhas com o mesmo arquivo são o mesmo relatório); PDF e Excel são arquivos diferentes. Criado do zero, algo novo no relatório ou ajuste. |
| **Tela ou relatório novo ou velho** | O arquivo diz: se o mesmo arquivo foi criado do zero num registro do controle, a mudança foi numa tela (ou relatório) **nova**; se não, numa **velha**, que já existia antes do controle. |
| **Banco** | Tabela nova (conta como API), colunas novas, índice, alteração ou dados, com o arquivo SQL. |
| **Situação** | Em desenvolvimento (só no SSD), Em teste, No ar. Só o que está **No ar** entra na cobrança. |
| **Dia e hora** | Os do commit no Git. Cada tela e cada relatório podem ter a hora em que ficaram prontos (`feito_em`); sem ela, vale a do primeiro commit do registro. |

## Cobrança

Botão **Cobrança** na tela do controle (`/admin/atualizacoes/cobranca`), e o último número do topo (o total do período aberto).

| Categoria | Preço de partida | Como conta |
| --- | --- | --- |
| Módulo grande | R$ 100 | por tela nova do módulo |
| Tela nova ou implementação | R$ 25 | cada tela nova (fora de módulo) e cada coisa nova numa tela ou num relatório que já existia |
| Relatório novo | R$ 50 | por tela onde aparece |
| API: tabela nova no banco | R$ 25 | por tabela nova (em qualquer tipo de registro) |
| Pequeno ajuste ou erro corrigido | R$ 5 | cada registro de ajuste ou erro; numa implementação ou módulo, o ajuste no banco (coluna, índice, dados) soma um ajuste |

- **Período**: do dia 15 ao dia 15 (o primeiro é 15/11 a 15/12/2026; o seguinte começa no dia depois do fechamento: 16/12/2026 a 15/01/2027, e assim por diante).
- **Preços editáveis** no fim da tela de Cobrança (`sgd_atualizacao_precos`). Mudar o preço vale para os períodos abertos.
- **Fechar como pago**: guarda o total, o dia e o valor do pagamento, as linhas da cobrança e os preços da época (`sgd_atualizacao_periodos`) e marca os registros (`periodo_id`). O que entrou num período pago não conta de novo, e mudar o preço depois não muda o que foi pago. Só fecha o período aberto mais antigo, e só depois de conferir os registros que vieram do Git. O último período fechado pelo sistema pode ser **reaberto** (se foi fechado por engano).
- **Ainda não subiu**: o que está em desenvolvimento ou em teste fica fora do total, com o valor de quando subir. Quando ficar "No ar", entra no período aberto.
- Registro antigo que ainda não foi pago (cadastrado depois, ou que só subiu agora) entra no primeiro período aberto.
- **No ar, mas sem valor**: registro do período que não somou nada (ex.: módulo sem tela marcada), para conferir.
- O que subiu até **14/11/2026** já foi pago em novembro, antes da cobrança pelo sistema: fica como um período pago sem valores, com a lista do que entrou. O Conector Enel, que ainda não subiu, ficou fora e entra quando subir.
- **Imprimir**: o relatório de atividades do período (resumo por categoria, cada item com dia, hora, onde aparece e valor, o que ainda não subiu e o total), para imprimir ou salvar em PDF.

## Tela

- Os 8 números do topo, em duas linhas: os tipos (Módulos grandes, Implementações, Pequenos ajustes, Erros corrigidos) e o que eles produziram (Telas novas, Relatórios novos por tela, Mexeram no banco), mais a Cobrança do período aberto. Os sete primeiros são do período filtrado; cada um abre a sua lista, e clicar de novo volta para tudo.
- Toda lista (registros, telas, relatórios e banco) mostra o **tipo** de cada linha; o registro que já entrou num período pago leva a etiqueta **Pago**.
- As abas Telas e Relatórios separam **Criadas do zero**, **Algo novo**, **Ajustes** e **Todas**, com o arquivo de cada uma e, no que mudou, se foi em tela (ou relatório) nova ou velha.
- Filtros: ano, mês, área, situação e busca (título, tela, relatório, arquivo, tabela ou hash do commit).
- **Relatório**: o mesmo filtro em folha A4, para imprimir ou salvar em PDF.
- **Banco de dados**: a coluna "Neste banco" é conferida na hora, no banco que o sistema está usando (`App\Services\Atualizacoes\ConferenciaBanco`): tabela existe? colunas existem? índice existe? Alteração e dados não dá para conferir sozinho: use "Marcar aplicado". Se faltar algo, aparece um aviso vermelho no topo.
- No formulário, cada tipo mostra quanto vale (pela tabela de preços). O relatório tem uma linha por tela onde aparece: use o botão de duplicar e troque a tela. A mesma linha repetida (mesmo arquivo, tela e tipo) entra uma vez só.

## Buscar no Git

O botão **Buscar no Git** (ou `php artisan sgd:atualizacoes-git`, que pode rodar no fim do deploy) lê os commits desde 01/10/2026 da pasta do sistema (`App\Services\Atualizacoes\ImportadorGit`). Cada commit que ainda não está no controle vira um registro **para conferir**, já com sugestões:

- tipo: **erro corrigido** pelas palavras da mensagem (corrige, conserta, erro, bug, não abre...); **módulo grande** quando o commit criou a ligação de uma área nova (um `ServiceProvider` ou um arquivo de rotas novo); **implementação** quando criou tela ou relatório; senão **pequeno ajuste**. "Algo novo" numa tela que já existia não dá para saber pelo Git: vem como ajuste, e quem confere troca;
- área pelos arquivos mexidos;
- telas: **criada do zero** só quando o arquivo da tela foi criado no commit (uma por tela: criar e editar no mesmo formulário, abas e tipos contam uma vez); tela que já existia e mudou é **ajuste**;
- relatórios: **uma linha por tela onde aparece**. A rota com vários valores (`/listagem/{tipo}/pdf` com 5 tipos) vira 5 linhas. Arquivo criado = criado do zero; arquivo mexido = ajuste;
- mais de 5 telas (ou relatórios) mexidos no mesmo commit é tarefa em série (como o padrão visual): fica só a atividade, sem um ajuste por tela;
- tela que já está no controle com o mesmo arquivo vem com o mesmo nome e endereço; relatório com o mesmo arquivo e endereço vem com o mesmo nome e tela;
- banco: `CREATE TABLE`, `ADD COLUMN`, `ADD INDEX`, `UPDATE/INSERT` dos arquivos de `database/sql` e as tabelas e colunas das migrations novas;
- feito por: quem fez o commit (o usuário do GitHub da Luanna vira "Luanna"). No formulário novo, já vem o nome de quem está logado.

Commits com a mesma mensagem viram um registro só. Ao salvar o registro, ele fica conferido e a tela já abre o próximo para conferir. Enquanto houver registro para conferir no período aberto, a cobrança não fecha.

Quando um commit é de algo que já estava registrado como "Em desenvolvimento" (por exemplo, o Conector Enel quando subir), use **Juntar com** no registro que veio do Git: os commits passam para o registro antigo, ele fica "No ar" e o novo é apagado. Se o registro antigo tiver o mesmo arquivo SQL, ele já vem escolhido. Na lista, o registro que já foi pago aparece com "já pago".

Commit ligado a um registro (ou de um registro excluído) não volta. No formulário dá para ligar commits à mão, colando o hash (curto ou completo).

No servidor, o PHP roda o `git` com `safe.directory` da pasta do sistema, porque a pasta é do usuário do deploy. Se o Git não responder, a tela mostra o motivo e sugere o comando.

## Arquivos

| Arquivo | Para quê |
| --- | --- |
| `app/Http/Controllers/Admin/AtualizacaoController.php` | Telas, filtros, contagens, salvar, juntar, marcar aplicado, buscar no Git, relatório |
| `app/Http/Controllers/Admin/CobrancaController.php` | Cobrança: período, preços, fechar como pago, reabrir, imprimir |
| `app/Models/Atualizacoes/*` | `Atualizacao` e as filhas `AtualizacaoTela`, `AtualizacaoRelatorio`, `AtualizacaoBanco`, `AtualizacaoCommit`; `ItemDoControle` (arquivo, novo ou velho); `AtualizacaoPreco` e `AtualizacaoPeriodo` (cobrança) |
| `app/Services/Atualizacoes/Cobranca.php` | Preços, períodos de 15 a 15, as linhas e o total de cada período, fechar e reabrir |
| `app/Services/Atualizacoes/ImportadorGit.php` | Lê o Git e monta as sugestões |
| `app/Services/Atualizacoes/ConferenciaBanco.php` | Confere no banco se cada mudança já foi aplicada |
| `app/Console/Commands/AtualizacoesGit.php` | `php artisan sgd:atualizacoes-git` |
| `resources/views/admin/atualizacoes/*` | Lista com os números, formulário, relatório para imprimir, cobrança (tela e impressão) e aviso de SQL pendente |

## Tabelas

| Tabela | Conteúdo |
| --- | --- |
| `sgd_atualizacoes` | Um registro por atividade: data, tipo (`modulo`, `implementacao`, `ajuste` ou `erro`), erro (acompanha o tipo), área, título, detalhes, situação, feito por, origem (manual/git), conferido, período pago (`periodo_id`) |
| `sgd_atualizacao_telas` | Telas de cada registro: nome, endereço, arquivo, tipo (`nova` = criada do zero, `implementacao` = algo novo na tela, `ajuste`) e dia e hora (`feito_em`) |
| `sgd_atualizacao_relatorios` | Relatórios de cada registro, uma linha por tela onde aparece: nome, arquivo, tela, endereço, formato, tipo (`novo`, `implementacao`, `ajuste`) e dia e hora (`feito_em`) |
| `sgd_atualizacao_banco` | Mudanças no banco de cada registro |
| `sgd_atualizacao_commits` | Commits de cada registro (`atualizacao_id` vazio = commit visto e deixado de fora) |
| `sgd_atualizacao_precos` | Preço de cada categoria da cobrança (`modulo`, `tela`, `relatorio`, `api`, `ajuste`) |
| `sgd_atualizacao_periodos` | Períodos pagos: início, fim, total, valor e dia do pagamento, observação, as linhas e os preços da época (JSON). Sem linhas = pago antes da cobrança pelo sistema |

O próprio SQL converte o que foi gravado antes: os tipos antigos (novo, grande, simples) e os de 25/11/2026 (criação do zero, ajuste, erro) viram os tipos da cobrança (nos registros iniciais, as áreas novas viram módulo grande e o que pôs algo novo numa tela que já existia vira implementação; o resto da criação do zero vira implementação); as telas desses registros viram "algo novo na tela"; as linhas de relatório por arquivo (25/11) viram uma linha por tela; e os ajustes do menu lateral de 23/11 e 24/11 entram como pequenos ajustes, cada um com o seu commit.
