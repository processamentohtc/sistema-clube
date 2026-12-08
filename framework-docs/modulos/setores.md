# Módulo Setores

Os setores do clube. Começa com **Secretaria, Portaria, Limpeza, Cozinha, Bar, Manutenção e Quadras**, e a equipe cria outros pela tela. É a base para os avisos e as mensagens internas, que vão para o responsável de um setor ([ADR 0017](../adr/0017-mensagens-e-avisos-internos.md)).

Foi o primeiro módulo criado com o [gerador](../criar-um-modulo.md) e serve de modelo de cadastro simples.

## Telas e permissões
| Tela | Permissão |
|---|---|
| `/gestao/setores` (lista, busca e páginas) | `setores.ver` |
| `/gestao/setores/novo`, `/gestao/setores/{id}` (cadastrar e alterar) | `setores.editar` |
| excluir | `setores.excluir` |

Ao nascer, só o administrador tem essas permissões.

## Regras
- Nome obrigatório, sem repetir. A comparação ignora acentos e maiúsculas: "manutencao" acha "Manutenção".
- Excluir preserva o registro, para o histórico e a auditoria, e libera o nome.

## O que os outros módulos podem usar
`SetorRepository` e os eventos `SetorCadastrado`, `SetorAlterado` e `SetorExcluido`.

## Falta
Responsáveis e substitutos de cada setor, quando o clube definir.
