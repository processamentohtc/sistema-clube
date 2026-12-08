# Módulo Associados

Primeiro módulo de domínio e **referência** de como construir os demais (DDD em fatia vertical). Cadastro central do clube: titulares, dependentes e categorias.

## Camadas (`src/Modules/Associados/`)
- **Domain**: `Associado` (agregado), `Dependente`, `CategoriaAssociacao`, VO `Cpf` (valida/normaliza), enum `SituacaoAssociado`, eventos `AssociadoCadastrado` / `AssociadoAtualizado` / `AssociadoExcluido` (implementam `DomainEvent`), e as interfaces `AssociadoRepository` / `CategoriaRepository`.
- **Application**: casos de uso `CadastrarAssociado`, `EditarAssociado`, `ExcluirAssociado` + DTOs `NovoAssociado` / `AtualizacaoAssociado`.
- **Infrastructure**: `SqlAssociadoRepository`, `SqlCategoriaRepository` (data-mapper).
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
| GET | `/associados/{id}/excluir` | `associados.excluir` (explica e pede o motivo) |
| POST | `/associados/{id}/excluir` | `associados.excluir` (motivo obrigatório) |

As permissões são declaradas no namespace `associados.*` e semeadas (`db:seed`), vinculadas aos papéis Administrador e Secretaria.

## Exclusão lógica

`excluir` **não apaga** o registro: marca `associados.excluido_em`. O associado some da lista e da ficha (passa a responder 404), mas o dado, os dependentes e a trilha de auditoria são **preservados** — condizente com a auditoria imutável (doc 15) e com a integridade do histórico. `porId`/`todos` filtram `excluido_em IS NULL`; o CPF continua ocupado enquanto o registro existir. Uma eventual purga definitiva (LGPD/direito ao esquecimento) será uma operação separada e deliberada.

## Fluxo do cadastro
1. `AssociadoController::salvar` monta o DTO `NovoAssociado` a partir do formulário.
2. `CadastrarAssociado` valida (CPF, nome, CPF único), cria o agregado com dependentes, persiste e dispara `AssociadoCadastrado`.
3. A **auditoria** registra o evento automaticamente (via `DomainEvent`), sem chamada manual.

A edição (`EditarAssociado`) segue o mesmo desenho: valida, permite trocar a **situação** e os dependentes (substituídos em bloco), e dispara `AssociadoAtualizado`. A exclusão (`ExcluirAssociado`) dispara `AssociadoExcluido`. Os três entram na auditoria: a edição com o antes e depois de cada campo, a exclusão com o motivo, o CPF sempre mascarado. Salvar sem mudar nada não gera registro. A ficha leva ao histórico, que mostra também quem a abriu.

**Consentimento LGPD**: o cadastro exige aceite da Política de Privacidade (checkbox obrigatório + validação no servidor); guarda-se `consentimento_em`, preservado na edição. Ver [Acessibilidade e LGPD](../acessibilidade-e-lgpd.md).

## Ligações e permissões
Declaradas em `AssociadosModule`: `ligacoes()` e `permissoes()`. As categorias iniciais (Titular, Familiar, Temporário) vêm de uma migration do módulo.

## Lista e ficha
- **Busca** pelo que a pessoa diz no balcão ou ao telefone: nome, CPF ou telefone (com ou sem pontuação), e-mail ou **nome de um dependente**. A coluna `busca` é montada no repositório a cada gravação.
- **Filtro** por situação e páginas de 20. Na lista, o CPF aparece mascarado: basta para distinguir duas pessoas de mesmo nome.
- **Ficha:** telefone e e-mail tocáveis, inscrições em eventos que ainda vão acontecer (do módulo Inscrições, se ligado) e, por último, as ações menos comuns.
- **Dependentes:** o formulário mostra uma linha em branco e o botão "Acrescentar dependente". Sem JavaScript, três linhas.
