-- Tokens de API (Bearer) para integração máquina-a-máquina (ver doc 08/16).
-- Guardamos apenas o HASH do token (nunca o valor), mais um prefixo curto
-- para identificação na interface. Revogação por data (revogado_em).
CREATE TABLE api_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    nome TEXT NOT NULL,
    prefixo TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    criado_em TEXT NOT NULL DEFAULT (datetime('now')),
    ultimo_uso_em TEXT NULL,
    revogado_em TEXT NULL
);

CREATE INDEX idx_api_tokens_usuario ON api_tokens(usuario_id);
