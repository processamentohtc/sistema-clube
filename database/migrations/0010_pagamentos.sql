-- Fase 2 — Pagamento online da taxa de evento. Dialeto: SQLite (dev).

-- Código próprio da inscrição de convidado: dá a ele um endereço permanente
-- para rever o comprovante e pagar (sem conta). Escopo: uma única inscrição.
ALTER TABLE inscricoes ADD COLUMN codigo TEXT NULL;
UPDATE inscricoes SET codigo = 'ins_' || lower(hex(randomblob(16))) WHERE associado_id IS NULL;
CREATE UNIQUE INDEX idx_inscricoes_codigo ON inscricoes(codigo) WHERE codigo IS NOT NULL;

CREATE TABLE pagamentos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    inscricao_id INTEGER NOT NULL REFERENCES inscricoes(id),
    referencia TEXT NOT NULL UNIQUE,             -- nossa identificação junto ao provedor
    valor INTEGER NOT NULL,                      -- CENTAVOS: valor congelado da inscrição
    situacao TEXT NOT NULL DEFAULT 'aguardando', -- aguardando | pago | recusado | cancelado
    provedor TEXT NOT NULL,
    id_externo TEXT NULL,                        -- identificação no provedor
    url_pagamento TEXT NULL,                     -- página do provedor (nunca guardamos cartão)
    criado_em TEXT NOT NULL DEFAULT (datetime('now')),
    pago_em TEXT NULL
);

CREATE INDEX idx_pagamentos_inscricao ON pagamentos(inscricao_id);
-- No máximo UMA cobrança em aberto por inscrição: evita cobrar duas vezes.
CREATE UNIQUE INDEX idx_pagamentos_em_aberto ON pagamentos(inscricao_id) WHERE situacao = 'aguardando';
