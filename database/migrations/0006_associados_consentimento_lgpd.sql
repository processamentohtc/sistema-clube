-- Consentimento LGPD no cadastro (doc 15 §7): guarda QUANDO o consentimento
-- foi dado. Nulo = sem registro de consentimento (cadastros anteriores).
ALTER TABLE associados ADD COLUMN consentimento_em TEXT NULL;
