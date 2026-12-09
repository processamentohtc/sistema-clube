# Integração com outros sistemas

O sistema nasce **preparado para integrar** (requisito explícito). Isto orienta decisões desde o core, mesmo que a implementação completa venha depois.

## Princípios
- **API-first**: todo caso de uso relevante será exposto também por API REST versionada (`/api/v1`), com contrato estável (ver doc 09 da especificação).
- **Contrato estável**: mudanças que quebram o consumidor exigem nova versão; nunca alterar o significado de um campo existente.
- **Anti-Corruption Layer (ACL)**: ao consumir outro sistema (ex.: o **financeiro** que controla mensalidades), traduzimos o modelo dele para o nosso na camada de Infrastructure — o domínio não se contamina com formatos externos.

## Mecanismos previstos
1. **API REST** — JSON padronizado, autenticação por token; (paginação, idempotência em escrita e códigos ricos virão conforme a API crescer).
2. **Autenticação de máquina** — token Bearer para sistemas, distinto do login de usuário.
3. **Eventos de integração** — separados dos eventos de domínio; publicáveis via **webhook** ou fila para outro sistema consumir fatos do clube (ex.: "associado cadastrado").
4. **Consumo externo** — cliente HTTP (PSR-18) encapsulado em *gateways* na Infrastructure, atrás de interfaces do domínio.

## O que já existe (token Bearer + API de leitura)
Implementado no repositório (ver [módulo Api](modulos/api.md)):
- **Token Bearer** (`TokenAuth`): guarda só o hash (SHA-256), revogável; emitido por `php bin/console api:token <email> "<rótulo>"`.
- O middleware `Authenticate` aceita `Authorization: Bearer <token>` (além da sessão) e resolve o usuário dono do token.
- Rotas na **área `api`** (`Authorize`): exigem token + acesso operacional + permissão RBAC; negação responde em **JSON**.
- Endpoints de leitura: `GET /api/v1/associados` e `GET /api/v1/associados/{id}`.
- Toda chamada à API é **auditada** automaticamente (banco separado), atribuída ao usuário do token.

## O que já existe (consumir outro sistema)
- **Porta e adaptador** para cada sistema, sempre com um simulado: [pagamentos](modulos/pagamentos.md) e [mensalidades](modulos/mensalidades.md).
- **Fila com repetição segura** e rotinas ([tarefas automáticas](modulos/tarefas.md)).
- **Vínculos** entre a chave de lá e a nossa (`Kernel\Integracao\Vinculos`).

Para um sistema novo, siga o desenho do [módulo Legado](modulos/legado.md): uma porta no domínio de quem precisa, e um módulo que traduz.

Paginação e escrita pela API, e webhooks para avisar outros sistemas, seguem como evolução.

## Caso concreto: sistema financeiro
Mensalidades **não são construídas** aqui; ficam no sistema em Delphi e no banco. O portal mostra a *situação* do associado, consultada por uma porta e traduzida pelo módulo Legado. Hoje, com um simulador. [Como ligar o real](ligar-o-legado.md).
