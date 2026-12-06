# Módulo Associados

Primeiro módulo de domínio e **referência** de como construir os demais (DDD em fatia vertical). Cadastro central do clube: titulares, dependentes e categorias.

## Camadas (`src/Modules/Associados/`)
- **Domain**: `Associado` (agregado), `Dependente`, `CategoriaAssociacao`, VO `Cpf` (valida/normaliza), enum `SituacaoAssociado`, eventos `AssociadoCadastrado` / `AssociadoAtualizado` / `AssociadoExcluido` (implementam `DomainEvent`), e as interfaces `AssociadoRepository` / `CategoriaRepository`.
- **Application**: casos de uso `CadastrarAssociado`, `EditarAssociado`, `ExcluirAssociado` + DTOs `NovoAssociado` / `AtualizacaoAssociado`.
- **Infrastructure**: `PdoAssociadoRepository`, `PdoCategoriaRepository` (data-mapper sobre PDO).
- **Presentation**: `AssociadoController` + telas Twig (`lista`, `form` — serve para criar e editar, `ficha`).

## Rotas (todas privadas — ver doc 08)
| Método | Caminho | Permissão |
|--------|---------|-----------|
| GET | `/associados` | `associados.ver` |
| GET | `/associados/novo` | `associados.criar` |
| POST | `/associados` | `associados.criar` |
| GET | `/associados/{id}` | `associados.ver` |
| GET | `/associados/{id}/exportar` | `associados.ver` (exporta os dados em JSON — LGPD) |
| GET | `/associados/{id}/editar` | `associados.editar` |
| POST | `/associados/{id}` | `associados.editar` |
| POST | `/associados/{id}/excluir` | `associados.excluir` |

As permissões são declaradas no namespace `associados.*` e semeadas (`db:seed`), vinculadas aos papéis Administrador e Secretaria.

## Exclusão lógica

`excluir` **não apaga** o registro: marca `associados.excluido_em` (migration 0004). O associado some da lista e da ficha (passa a responder 404), mas o dado, os dependentes e a trilha de auditoria são **preservados** — condizente com a auditoria imutável (doc 15) e com a integridade do histórico. `porId`/`todos` filtram `excluido_em IS NULL`; o CPF continua ocupado enquanto o registro existir. Uma eventual purga definitiva (LGPD/direito ao esquecimento) será uma operação separada e deliberada.

## Fluxo do cadastro
1. `AssociadoController::salvar` monta o DTO `NovoAssociado` a partir do formulário.
2. `CadastrarAssociado` valida (CPF, nome, CPF único), cria o agregado com dependentes, persiste e dispara `AssociadoCadastrado`.
3. A **auditoria** registra o evento automaticamente (via `DomainEvent`), sem chamada manual.

A edição (`EditarAssociado`) segue o mesmo desenho: valida, permite trocar a **situação** e os dependentes (substituídos em bloco), e dispara `AssociadoAtualizado`. A exclusão (`ExcluirAssociado`) dispara `AssociadoExcluido`. Os três eventos entram na auditoria com descrição legível.

**Consentimento LGPD**: o cadastro exige aceite da Política de Privacidade (checkbox obrigatório + validação no servidor); guarda-se `consentimento_em` (migration 0006), preservado na edição. Ver [Acessibilidade e LGPD](../acessibilidade-e-lgpd.md).

## Fiação (container)
As interfaces de repositório são ligadas às implementações PDO em `config/container.php`:
```php
AssociadoRepository::class => autowire(PdoAssociadoRepository::class),
CategoriaRepository::class => autowire(PdoCategoriaRepository::class),
```

## Próximos passos
Busca/paginação na lista, consentimento LGPD no cadastro, e exposição por API (`/api/v1/associados`) quando o app entrar.
