-- Separa acesso interno (operacional) do acesso externo (portal).
-- Usuários internos: operacional = 1. Usuários de portal: operacional = 0 + associado_id.
ALTER TABLE usuarios ADD COLUMN operacional INTEGER NOT NULL DEFAULT 1;
