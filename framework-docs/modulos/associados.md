# Módulo Associados

Primeiro módulo de domínio e **referência** de como construir os demais (DDD em fatia vertical). Cadastro central do clube: titulares, dependentes e categorias.

## Camadas (`src/Modules/Associados/`)
- **Domain**: `Associado` (agregado), `Dependente`, `CategoriaAssociacao`, VO `Cpf` (valida/normaliza), enum `SituacaoAssociado`, evento `AssociadoCadastrado` (implementa `DomainEvent`), e as interfaces `AssociadoRepository` / `CategoriaRepository`.
- **Application**: `CadastrarAssociado` (caso de uso) + DTO `NovoAssociado`.
- **Infrastructure**: `PdoAssociadoRepository`, `PdoCategoriaRepository` (data-mapper sobre PDO).
- **Presentation**: `AssociadoController` + telas Twig (`lista`, `form`, `ficha`).

## Rotas (todas privadas — ver doc 08)
| Método | Caminho | Permissão |
|--------|---------|-----------|
| GET | `/associados` | `associados.ver` |
| GET | `/associados/novo` | `associados.criar` |
| POST | `/associados` | `associados.criar` |
| GET | `/associados/{id}` | `associados.ver` |

As permissões são declaradas no namespace `associados.*` e semeadas (`db:seed`), vinculadas aos papéis Administrador e Secretaria.

## Fluxo do cadastro
1. `AssociadoController::salvar` monta o DTO `NovoAssociado` a partir do formulário.
2. `CadastrarAssociado` valida (CPF, nome, CPF único), cria o agregado com dependentes, persiste e dispara `AssociadoCadastrado`.
3. A **auditoria** registra o evento automaticamente (via `DomainEvent`), sem chamada manual.

## Fiação (container)
As interfaces de repositório são ligadas às implementações PDO em `config/container.php`:
```php
AssociadoRepository::class => autowire(PdoAssociadoRepository::class),
CategoriaRepository::class => autowire(PdoCategoriaRepository::class),
```

## Próximos passos
Edição e exclusão (com permissões `associados.editar`/`excluir`), busca/paginação na lista, e exposição por API (`/api/v1/associados`) quando o portal/app entrarem.
