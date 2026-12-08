-- Limite de tentativas (login). Guarda só a chave em hash — nem e-mail, nem IP.
-- SQL padrão; o horário (segundos desde 1970) vem da aplicação (ADR 0007).
CREATE TABLE tentativas (
    marca VARCHAR(32) NOT NULL,   -- identifica a tentativa, para poder desfazê-la
    chave VARCHAR(64) NOT NULL,
    ocorrida_em BIGINT NOT NULL,
    PRIMARY KEY (marca, chave)
);

CREATE INDEX idx_tentativas_chave ON tentativas(chave, ocorrida_em);
