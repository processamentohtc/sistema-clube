-- Exclusão lógica de associados: preserva histórico, dependentes e trilha de
-- auditoria. Um associado "excluído" sai da lista, mas o dado não é apagado.
ALTER TABLE associados ADD COLUMN excluido_em TEXT NULL;

CREATE INDEX idx_associados_excluido ON associados(excluido_em);
