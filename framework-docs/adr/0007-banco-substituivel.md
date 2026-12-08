# ADR 0007 — Banco de dados substituível

- **Data:** 2026-12-08
- **Status:** aceito e implementado (fase E3 do [planejamento](../planejamento.md)). Complementa o ADR 0002.

## Contexto
O banco pode mudar. O domínio já estava isolado por interfaces de repositório, mas o SQL e as migrations usavam recursos exclusivos do SQLite. Trocar o `DB_DSN` não funcionava.

## Alternativas
| Opção | A favor | Contra |
|---|---|---|
| Continuar com PDO e "cuidar" do SQL | nenhuma dependência | era a situação anterior, e já tinha escapado; cada banco exigiria cópia das migrations |
| Dialeto próprio | controle total | reinventa um problema resolvido |
| Doctrine **ORM** | muito pronto | camada grande, comportamento implícito, reescrita de todos os repositórios |
| **Doctrine DBAL**, sem ORM | conexão, tipos e criação de tabelas independentes de banco; mantém nossos repositórios | uma dependência; SQL escrito à mão ainda pode ser específico |

## Decisão
1. `Connection` usa **DBAL**. Repositórios seguem como data-mappers (`Sql*Repository`), com SQL padrão.
2. Migrations em PHP, com `Esquema` e `Tabela`, uma camada fina nossa. **Só ela conhece a API de tabelas do DBAL**, que ainda muda entre versões; assim, migrations antigas não precisam ser reescritas.
3. **Data e hora vêm da aplicação**, por relógio injetável (PSR-20). `Carimbo` grava momentos do sistema em UTC. Horário digitado por pessoa fica na hora do clube.
4. O que é diferente entre bancos fica em `Connection` e em nenhum outro lugar.
5. Bancos suportados = **os que a verificação do GitHub testa**:

| Banco | Uso | Configuração |
|---|---|---|
| **SQLite** | desenvolvimento e testes | `sqlite:storage/database.sqlite` |
| **PostgreSQL** (testado no 17) | produção, recomendado | `pgsql:host=...;port=5432;dbname=...` |
| **MariaDB** (testado no 10.11; é a mínima) | produção | `mariadb:host=...;port=3306;dbname=...` |

MySQL é recusado: é parecido com MariaDB, mas não é testado.

## PostgreSQL ou MariaDB?
Os dois atendem. O PostgreSQL é o recomendado porque desfaz uma atualização de estrutura que falhe no meio. **O MariaDB não desfaz**: cada mudança de tabela é definitiva na hora. Nele, faça backup antes de atualizar o sistema. Se o clube já administra um MariaDB, essa experiência pesa mais do que a diferença.

## Regras para escrever SQL
- Parâmetros sempre com `?`. Lógico com `TRUE`/`FALSE`, nunca `1`/`0`.
- Sem `ON CONFLICT`, `INSERT IGNORE`, `RETURNING` e afins: tente gravar e trate `UniqueConstraintViolationException`.
- Sem índice parcial (o MariaDB não tem). Para "no máximo um em aberto", use uma coluna única que fica nula depois, como `pagamentos.em_aberto_de`.
- Busca por texto: `LOWER(coluna) LIKE ?`. A ordem alfabética com acentos varia entre bancos.
- Migration publicada nunca muda; a correção é outra migration, pequena.

## Trava
- A bateria inteira roda nos três bancos no GitHub (`tests/BancoDeTeste.php`). `BancoTest` descreve o que esperamos de qualquer banco.
- `RegrasDeCodigoTest` recusa recursos exclusivos de um banco fora de `Connection`.

## Consequências
- "Qualquer banco" não é prometido; trocar entre os testados é configuração, e acrescentar um é trabalho limitado a `Connection` e à verificação.
- **Trocar de banco não transporta os dados.** Levar dados reais de um banco a outro é uma tarefa própria, com conferência.
- Bancos de desenvolvimento anteriores à E3 são recriados com `composer recriar`.

O banco do sistema legado **não** entra aqui: ele é acessado por um adaptador (ADR 0009).
