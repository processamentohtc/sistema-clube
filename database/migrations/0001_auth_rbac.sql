-- Identidade e acesso + RBAC (motor central). Dialeto: SQLite (dev).
CREATE TABLE usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    senha_hash TEXT NOT NULL,
    is_admin INTEGER NOT NULL DEFAULT 0,
    associado_id INTEGER NULL,
    ativo INTEGER NOT NULL DEFAULT 1,
    criado_em TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE papeis (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL UNIQUE,
    descricao TEXT NULL
);

CREATE TABLE permissoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nome TEXT NOT NULL UNIQUE,
    descricao TEXT NULL
);

CREATE TABLE papel_usuario (
    papel_id INTEGER NOT NULL REFERENCES papeis(id) ON DELETE CASCADE,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    PRIMARY KEY (papel_id, usuario_id)
);

CREATE TABLE permissao_papel (
    permissao_id INTEGER NOT NULL REFERENCES permissoes(id) ON DELETE CASCADE,
    papel_id INTEGER NOT NULL REFERENCES papeis(id) ON DELETE CASCADE,
    PRIMARY KEY (permissao_id, papel_id)
);
