# Migração segura para múltiplos municípios

Esta alteração transforma o banco atual de Mombaça no banco compartilhado do SGD. Ela não exclui nem move registros: cria o cliente Mombaça, adiciona `cliente_id` às tabelas de negócio, preenche os dados existentes e vincula os usuários atuais.

## Antes da implantação

1. Gere e baixe um backup novo do banco de produção.
2. Teste o backup em uma base separada (homologação).
3. Confirme que o `.env` aponta `DB_DATABASE` para o banco atual do SGD Demandas.
4. Troque a senha que já esteve escrita em `config/database.php` e mantenha credenciais apenas no `.env` do servidor.

## Homologação com SQL direto

Como este projeto aplica alterações de banco por SQL, importe em uma cópia do banco de produção:

```text
sql/2026_08_03_multimunicipio_sgdemandas.sql
```

Não execute a migration PHP e o arquivo SQL no mesmo banco. Ambos representam a mesma alteração.

Conferências no banco:

```sql
SELECT id, nome, codigo, status FROM clientes;

SELECT permissao, COUNT(*) AS total
FROM cliente_user
GROUP BY permissao;

SELECT COUNT(*) AS sem_cliente FROM demandas WHERE cliente_id IS NULL;
SELECT COUNT(*) AS sem_cliente FROM setores WHERE cliente_id IS NULL;
SELECT COUNT(*) AS sem_cliente FROM solicitantes WHERE cliente_id IS NULL;
```

Os três últimos resultados devem ser zero. Também devem ser testados login, dashboard, listagem/criação de demandas, chat, anexos e troca de município.

## Produção

Aplicar o arquivo SQL em uma janela curta de manutenção e, depois, limpar os caches da aplicação:

```bash
php artisan down --retry=60
php artisan optimize:clear
php artisan optimize
php artisan up
```

Depois, valide primeiro com uma conta administradora. Mombaça será selecionada automaticamente enquanto a conta tiver acesso a somente esse município.

## Reversão

Se a homologação falhar, não publique. Se houver falha em produção, mantenha o sistema em manutenção e restaure o backup completo. Não use rollback depois que dados de um segundo município forem cadastrados, pois remover `cliente_id` misturaria os contextos.
