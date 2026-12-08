# ADR 0003 — Auditoria em banco de dados separado

- **Data:** 2026-12-06
- **Status:** aceito; complementado pelo [ADR 0015](0015-auditoria-detalhada.md) (registro afetado, antes e depois, corrente e guarda de 5 anos)

## Contexto
A auditoria é um requisito **obrigatório, transversal e não-negociável** (especificação, doc 15): registrar quem fez o quê, quando, de onde e em qual módulo, de forma legível a leigos, **imutável** e em **banco separado** do operacional. O esqueleto gravava a trilha num arquivo de log (`storage/logs/audit.log`), o que não atende à separação nem à consulta.

## Decisão
Gravar a trilha em um **banco de dados separado**, via uma conexão própria (`AuditConnection`, bloco de config `auditoria`, `AUDIT_DB_DSN`). A escrita passa só pela camada central (`AuditStore`), que é **append-only** (nunca `UPDATE`/`DELETE`). A única exceção é o descarte do que passou do prazo de guarda, por comando no servidor (ADR 0015). A aplicação lê a trilha apenas pela tela de consulta (módulo `Auditoria`, somente leitura, permissão sensível `auditoria.ver`).

- **Captura automática**: o `AuditSubscriber` (núcleo) ouve `AccessOccurred` (middleware de acesso) e **qualquer** `DomainEvent` (de qualquer módulo). Nenhum módulo precisa "lembrar" de auditar.
- **Contexto do ator**: `AuditContext` (instância única por requisição) é preenchido pelo middleware antes de processar, para que os eventos de domínio disparados dentro dos casos de uso saibam quem agiu (IP, S.O., navegador).
- **Campos**: usuário, data/hora (com fuso), IP, S.O., navegador, dispositivo (interpretados do `User-Agent` por `UserAgentParser`, guardando também o UA bruto), módulo, operação, descrição legível e detalhes técnicos (JSON).
- **Esquema sob demanda**: `AuditStore::garantirEsquema()` cria a tabela (idempotente) no primeiro uso e no `db:migrate` — a auditoria não pode depender de setup manual.

## Razões
1. **Integridade**: comprometer o banco operacional não apaga a trilha.
2. **Desempenho**: o volume de auditoria não pesa nas consultas do dia a dia.
3. **Retenção/backup próprios**: a trilha pode ter políticas distintas.
4. **Imutabilidade**: sem caminho de escrita que altere/apague — só INSERT e SELECT.

## Consequências
- Duas conexões: operacional e de auditoria (hoje dois arquivos SQLite; em produção, bancos/servidores distintos via `AUDIT_DB_DSN`).
- Se a escrita no banco de auditoria falhar, o evento é **espelhado no arquivo** (`AuditLogger`) para não se perder e poder ser reprocessado — a resposta ao usuário nunca é quebrada pela auditoria.
- Escrita ainda **síncrona**; o doc 15 prevê fila/assíncrono garantido como evolução.
- Abrir uma tela comum não é registrado desde a E5.4 (doc 15 §5); dado pessoal e recusa, sempre.

## Referência
Especificação, doc 15 (auditoria) e doc 11 (RF22, RNF07, RNF14).
