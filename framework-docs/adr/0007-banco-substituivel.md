# ADR 0007 — Banco de dados substituível

- **Data:** 2026-12-08
- **Status:** aceito; implementação na fase E3 do [planejamento](../planejamento.md). Complementa o ADR 0002.

## Contexto
O banco pode mudar. O domínio já está isolado por interfaces de repositório, mas o SQL e as migrations usam recursos exclusivos do SQLite. Trocar o `DB_DSN` hoje não funciona.

## Alternativas
| Opção | A favor | Contra |
|---|---|---|
| Continuar com PDO e "cuidar" do SQL | nenhuma dependência | é a situação atual, e já escapou; cada banco exigiria cópia das migrations |
| Dialeto próprio | controle total | reinventa um problema resolvido |
| Doctrine **ORM** | muito pronto | camada grande, comportamento implícito, reescrita de todos os repositórios |
| **Doctrine DBAL**, sem ORM | conexão, tipos e criação de tabelas independentes de banco; mantém nossos repositórios | uma dependência; SQL escrito à mão ainda pode ser específico |

## Decisão
1. `Connection` passa a usar **DBAL**. Repositórios seguem como data-mappers, com SQL padrão.
2. Migrations em PHP pela API de esquema do DBAL. Como não há produção, as atuais são substituídas por uma **base única**.
3. **Data e hora vêm da aplicação**, por um relógio injetável (PSR-20), em UTC. Nada de `datetime('now')` no SQL.
4. Particularidade inevitável de um banco fica em uma classe de infraestrutura, nunca espalhada.
5. Bancos suportados = **os que a integração contínua testa**: SQLite (desenvolvimento) e PostgreSQL (recomendado para produção). Outro banco entra quando entrar na bateria.
6. A auditoria segue as mesmas regras, em conexão separada.

## Trava
A mesma bateria de testes de repositório roda nos dois bancos. Teste de arquitetura proíbe funções exclusivas conhecidas (`datetime('now')`, `INSERT OR`, `randomblob`).

## Consequências
"Qualquer banco" não é prometido; trocar entre os testados é configuração, e acrescentar um é trabalho limitado à infraestrutura. Bancos de desenvolvimento existentes serão recriados pelo seed.

O banco do sistema legado **não** entra aqui: ele é acessado por um adaptador (ADR 0009).
