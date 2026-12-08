# ADR 0002 — Persistência com data-mapper sobre PDO; SQLite no dev

- **Data:** 2026-12-06
- **Status:** aceito; a parte de PDO e de dialeto SQLite foi substituída pelo [ADR 0007](0007-banco-substituivel.md)

## Contexto
A primeira fatia (módulo Associados) precisa de persistência. As opções eram Doctrine ORM, Cycle ORM ou um data-mapper manual sobre PDO. O ambiente de dev não tinha servidor de banco configurado e o PHP CLI expõe drivers `sqlite` e `mysql`.

## Decisão
Usar **PDO com repositórios manuais (data-mapper)**: entidades de domínio puras, hidratadas/persistidas por repositórios na Infrastructure, atrás de interfaces no Domain. Banco de **dev/testes = SQLite** (arquivo e `:memory:`); **produção = PostgreSQL/MySQL** via `DB_DSN`.

## Razões
- Coerente com "PHP puro / framework próprio": transparência e controle, sem acoplar o domínio a um ORM.
- SQLite dá zero-setup para rodar e para testes rápidos (`:memory:`), sem servidor.
- A interface de repositório isola a escolha: trocar por Doctrine/Cycle depois não toca o domínio.

## Consequências
- As migrations atuais usam dialeto SQLite; ao migrar para PostgreSQL será preciso revisar tipos/`datetime('now')` (ou adotar uma ferramenta de migrations multi-dialeto).
- Mapeamento é manual (mais código de repositório), aceitável no tamanho atual.

## Referência
Especificação, doc 16 §8 (persistência) e doc 17 (MVP).
