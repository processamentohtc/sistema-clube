-- Fase 2 — Inscrição de CONVIDADO por token (sem conta). Dialeto: SQLite (dev).
-- O evento ganha um token de convite (link público compartilhável); a inscrição
-- ganha os dados do convidado e o consentimento LGPD coletado no formulário.

ALTER TABLE eventos ADD COLUMN token_convite TEXT NULL;
-- Único quando presente (vários eventos podem não ter token ao mesmo tempo).
CREATE UNIQUE INDEX idx_eventos_token ON eventos(token_convite) WHERE token_convite IS NOT NULL;

ALTER TABLE inscricoes ADD COLUMN convidado_nome TEXT NULL;
ALTER TABLE inscricoes ADD COLUMN convidado_email TEXT NULL;
ALTER TABLE inscricoes ADD COLUMN convidado_telefone TEXT NULL;
ALTER TABLE inscricoes ADD COLUMN consentimento_em TEXT NULL;  -- LGPD do convidado
