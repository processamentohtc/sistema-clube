-- Fase 2 — Eventos (torneios, aulões, festas). Dialeto: SQLite (dev).
-- Base das Inscrições (associado logado e convidado por token) e da taxa de evento.
CREATE TABLE eventos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titulo TEXT NOT NULL,
    descricao TEXT NULL,
    local TEXT NULL,
    inicio_em TEXT NOT NULL,              -- data/hora de início (ISO 'Y-m-d H:i:s')
    inscricoes_ate TEXT NULL,            -- encerramento das inscrições (NULL = até o início)
    vagas INTEGER NULL,                  -- NULL = sem limite
    taxa_associado INTEGER NOT NULL DEFAULT 0,   -- em CENTAVOS (evita float)
    taxa_convidado INTEGER NOT NULL DEFAULT 0,   -- em CENTAVOS
    situacao TEXT NOT NULL DEFAULT 'rascunho',   -- rascunho | publicado | encerrado | cancelado
    criado_em TEXT NOT NULL DEFAULT (datetime('now')),
    excluido_em TEXT NULL                 -- exclusão lógica (preserva histórico/auditoria)
);

CREATE INDEX idx_eventos_situacao ON eventos(situacao);
CREATE INDEX idx_eventos_inicio ON eventos(inicio_em);
