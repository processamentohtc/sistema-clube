-- Cadastro central: associados, dependentes e categorias. Dialeto: SQLite (dev).
CREATE TABLE categorias_associacao (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL UNIQUE,
    descricao TEXT NULL,
    ativo INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE associados (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    cpf TEXT NOT NULL UNIQUE,
    email TEXT NULL,
    telefone TEXT NULL,
    categoria_id INTEGER NULL REFERENCES categorias_associacao(id),
    situacao TEXT NOT NULL DEFAULT 'ativo',
    criado_em TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE dependentes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    associado_id INTEGER NOT NULL REFERENCES associados(id) ON DELETE CASCADE,
    nome TEXT NOT NULL,
    parentesco TEXT NULL,
    nascimento TEXT NULL
);

CREATE INDEX idx_dependentes_associado ON dependentes(associado_id);
CREATE INDEX idx_associados_categoria ON associados(categoria_id);
