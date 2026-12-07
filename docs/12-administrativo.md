> Trazido do SGF em 07/12/2026 e adaptado para o SGDemandas (tabelas `sgd_`, demandas no lugar de UCs, cobrança a partir de 07/12/2026).

# Área administrativa

Link **Administrativo**, pequeno, no rodapé da tela "Qual base você deseja acessar?" (escolher o município), entre
"Acesso seguro" e a quantidade de bases (só perfil Master). Ao clicar, o link vira o campo da
**senha do administrativo**, ali mesmo (Esc volta ao link). Essa senha é só da área
administrativa: não é a senha do login. Só quem sabe a senha entra, mesmo sendo Master.

Endereço: `/administrativo`. Quando a área está bloqueada, o próprio endereço mostra o campo
da senha.

## Telas fora do sistema

Todas as telas do administrativo abrem **fora do sistema**: sem o menu lateral e sem o topo de dentro
das bases, no mesmo visual da tela de escolher a base. São a área administrativa, a gestão de bases
(lista, criar e editar), a Central de Atualizações (lista, registrar e editar) e as Cobranças. A
moldura é o layout `layouts/administrativo.blade.php`.

Com a área liberada, aparece a barra do administrativo:
- à esquerda: **Administrativo**, **Bases**, **Central de Atualizações** e **Cobranças** (a tela aberta fica marcada);
- à direita: **Escolher base** (volta para o sistema) e **Bloquear**.

Só o **Entrar** de uma base leva para dentro do sistema. O caminho no topo de cada tela começa em
"Administrativo", não no "Início" do sistema.

## O que tem dentro

- **Bases dos municípios**: todas as bases, com:
  - as demandas de cada uma: o total e quantas estão ativas (em aberto);
  - os usuários de cada base;
  - os botões **Entrar** (só nas bases em que o seu usuário está) e **Editar**;
  - a linha de total;
  - **Gestão de bases** e **Criar nova base**. O "Criar nova base" saiu da tela de escolher a base e veio para cá.
- **Central de Atualizações**: abre o Controle de Atualizações (`/admin/atualizacoes`). O cartão
  mostra quantos registros há, quantos estão para conferir e a data da última atualização.
- **Cobranças**: abre a cobrança do período aberto (`/admin/atualizacoes/cobranca`), com o valor
  até agora.
- **Trocar a senha do administrativo**: pede a senha atual. A senha nova precisa de pelo menos 8 caracteres.

As contagens de demandas vão direto na tabela `demandas`, sem o filtro da base
escolhida. Assim aparecem todas as bases, com ou sem base escolhida na sessão.

## Senha

- Fica na tabela `sgd_configuracoes`, chave `administrativo.senha`, só como hash (bcrypt).
  A tabela é criada pelo `database/sql/2026-11-26-administrativo.sql`.
- **A primeira vez** é definida no servidor, por quem tem acesso a ele. Na VPS, como root:

  ```bash
  su - deploy -c 'cd /var/www/sgdemandas && php artisan sgd:senha-administrativo'
  ```

  O comando pede a senha duas vezes e não mostra nada na tela. Rodar de novo troca a senha.
- Depois dá para trocar dentro da área administrativa, com a senha atual.
- Vale para todos os usuários Master.

## Quanto tempo fica liberada

- Depois da senha certa, a área fica liberada **nesta sessão** por **30 minutos sem uso**.
  Cada página da área aberta renova o prazo.
- **Bloquear** (botão na área) ou **Sair** do sistema fecham na hora.
- 5 senhas erradas seguidas travam as tentativas desse usuário por 1 minuto. Cada senha
  errada fica no log (usuário e IP).

## O que passa a pedir a senha

| Endereço | O que é |
|---|---|
| `/administrativo` | a área administrativa |
| `/clientes/...` | gestão de bases: criar, editar, usuários e excluir (inclui o "Gestão de Base" do menu) |
| `/admin/atualizacoes/...` | Controle de Atualizações, Cobrança e impressões |

Quem chega por um link direto (por exemplo, pelo menu) vê o campo da senha. Depois da senha
certa, volta para a página que tinha pedido.

## Arquivos

- `app/Services/Administrativo/SenhaAdministrativo.php`: a senha e a liberação na sessão.
- `app/Http/Middleware/LiberaAdministrativo.php`: o middleware `administrativo`, registrado em
  `bootstrap/app.php`.
- `app/Http/Controllers/Admin/AdministrativoController.php`: a área, entrar, bloquear e trocar a senha.
- `app/Console/Commands/SenhaAdministrativo.php`: o comando `sgd:senha-administrativo`.
- `routes/web.php`: as rotas `administrativo.*` e o middleware na gestão de bases.
- `app/Providers/AtualizacoesServiceProvider.php`: o middleware no Controle de Atualizações.
- `resources/views/administrativo/`: `senha.blade.php` e `index.blade.php`.
- `resources/views/auth/escolher.blade.php`: o link Administrativo no rodapé. O topo e o estilo dessa tela
  foram para `auth/_seletor-topo.blade.php` e `auth/_seletor-estilo.blade.php`, usados também
  pela área administrativa.
- `resources/views/layouts/administrativo.blade.php`: a moldura das telas do administrativo, fora do sistema,
  com a barra do administrativo.
- O caminho "Administrativo" no topo das telas do Controle de Atualizações e da gestão de bases. Essas telas
  usam `:inicio="false"` no `x-sgf.cabecalho`, que tira o "Início" do sistema do caminho.
