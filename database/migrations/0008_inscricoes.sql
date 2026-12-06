-- Fase 2 — Inscrições em eventos. Dialeto: SQLite (dev).
-- Neste incremento: inscrição do ASSOCIADO logado. A coluna associado_id já
-- nasce anulável para acomodar, no próximo incremento, a inscrição de
-- CONVIDADO por token (sem conta) sem precisar reconstruir a tabela.
CREATE TABLE inscricoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    evento_id INTEGER NOT NULL REFERENCES eventos(id),
    associado_id INTEGER NULL REFERENCES associados(id),
    valor INTEGER NOT NULL DEFAULT 0,          -- CENTAVOS: snapshot da taxa no ato
    situacao TEXT NOT NULL DEFAULT 'pendente', -- pendente | confirmada | cancelada | lista_espera
    criado_em TEXT NOT NULL DEFAULT (datetime('now')),
    cancelado_em TEXT NULL
);

CREATE INDEX idx_inscricoes_evento ON inscricoes(evento_id);
CREATE INDEX idx_inscricoes_associado ON inscricoes(associado_id);
