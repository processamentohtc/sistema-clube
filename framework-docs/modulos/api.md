# Módulo API (integração por token Bearer)

API REST de integração **máquina-a-máquina**, a fundação da integração futura com outro sistema (doc 16 da especificação). Autenticação por **token Bearer**, autorização pelo mesmo RBAC central, e respostas em JSON.

## Autenticação: token Bearer (`TokenAuth`, núcleo)
- O cliente envia `Authorization: Bearer <token>`. O middleware `Authenticate` tenta o token **antes** da sessão e resolve o usuário dono.
- O token é um segredo de alta entropia (`clube_` + 48 hex). O sistema guarda **apenas o hash SHA-256** (nunca o valor) + um prefixo curto para identificação. A busca é direta pelo hash (rápida, indexada).
- **Revogável** (`revogado_em`) e com `ultimo_uso_em`. Tabela `api_tokens`.

### Emitir um token
```bash
php bin/console api:token integracao@clube.test "Integração financeiro"
```
O valor aparece **uma única vez** — guarde-o. Em dev, o `db:seed` cria a conta de serviço `integracao@clube.test` (papel **Integração**, só `associados.ver`) e um **token fixo de desenvolvimento** (ver `ContasDeDemonstracao`, no módulo Identidade; nunca use token fixo em produção).

## Autorização: área `api` (`Authorize`)
As rotas declaram `['area' => 'api', 'permission' => '...']`. A regra é a mesma da área interna — exige **acesso operacional** e a **permissão** no RBAC — mas a **negação responde em JSON** (`{"erro": "..."}`), com 401 (sem/!token válido) ou 403 (sem permissão). Um usuário de portal é barrado.

## Endpoints (v1, somente leitura)
| Método | Caminho | Permissão | Resposta |
|--------|---------|-----------|----------|
| GET | `/api/v1/associados` | `associados.ver` | `{ "dados": [ {resumo}, … ] }` (sem dependentes) |
| GET | `/api/v1/associados/{id}` | `associados.ver` | `{ "dados": {cadastro completo + dependentes} }` |

`AssociadosApiController` reaproveita o domínio de Associados (não tem domínio próprio). Exemplo de detalhe:
```json
{ "dados": { "id": 1, "nome": "Carlos Andrade",
  "cpf": { "valor": "52998224725", "formatado": "529.982.247-25" },
  "categoria": { "id": 1, "nome": "Titular" },
  "situacao": { "codigo": "ativo", "rotulo": "Ativo" },
  "dependentes": [ { "nome": "João Andrade", "parentesco": "Filho" } ] } }
```

## Auditoria
Toda chamada à API é **auditada automaticamente** (banco separado), atribuída ao usuário dono do token — a mesma trilha das ações web. Nada a mais a fazer no módulo.

## Verificado
`curl` sem token → **401 JSON**; com o token de dev → **200 JSON**; o acesso aparece na auditoria como módulo **Api**, usuário "Integração (API)". Testado em `TokenAuthTest` (geração, hash, revogação, inativo, idempotência), `AuthorizeTest` (área api) e `HttpKernelTest` (401 JSON sem token).

## Próximos passos
Escrita via API (POST/PUT com idempotência), paginação e filtros na lista, versionamento de contrato e webhooks de eventos de integração.
