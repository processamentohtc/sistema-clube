# Módulo Portal (do associado)

Área **externa autenticada** do sistema: o associado entra com login próprio e vê **apenas os seus dados**. É a contraprova da separação interno × externo exigida pelos docs 08 e 10 da especificação — e o segundo módulo de domínio depois de [Associados](associados.md).

## Princípios

- **Acesso operacional separado.** O usuário de portal tem `operacional = 0`: ele **não entra na área interna**. Um usuário interno (secretaria/admin) tem `operacional = 1` e **não entra no portal**. A regra vive no middleware `Authorize` (núcleo), não no módulo.
- **Escopo por dono.** O painel usa **sempre** o `associado_id` vinculado ao usuário logado (na sessão), **nunca** um id vindo da URL. Assim o associado jamais alcança o cadastro de terceiros.
- **Reaproveita o domínio de Associados.** O Portal não tem domínio próprio: lê pelas interfaces `AssociadoRepository` / `CategoriaRepository` já existentes. É só uma camada de apresentação com escopo restrito.

## Camadas (`src/Modules/Portal/`)
- **Presentation**: `PortalController::painel` + tela Twig `portal/painel.html.twig`.
- **PortalModule**: registra a rota declarando `['area' => 'portal']`.

Sem `Domain`/`Application`/`Infrastructure` próprios — de propósito: a fonte da verdade continua no módulo Associados.

## Rotas
| Método | Caminho | Área | Quem entra |
|--------|---------|------|-----------|
| GET | `/portal` | `portal` | usuário logado **vinculado a um associado** |

A rota **não** declara permissão RBAC: pertencer ao portal (ter `associado_id`) já é a autorização. O RBAC central governa a **área interna**; o portal é governado pelo vínculo com o associado.

## Como a separação é imposta (`Authorize`, núcleo)

```
público            → passa
sem usuário        → 401
área 'portal'      → exige associado_id (senão 403 "Área exclusiva de associados.")
área 'interno'     → exige operacional = 1 (senão 403 "Você não tem acesso à área interna.")
                     + permissão RBAC, se a rota declarar uma
```

O login (`IdentidadeModule`) redireciona por tipo de usuário: operacional → `/associados`; associado de portal → `/portal`.

## Verificado de ponta a ponta
- `carlos@clube.test` (portal) entra e vê o próprio cadastro + dependentes, com a navegação do **Portal** (sem links internos).
- O mesmo usuário em `/associados` recebe **403** ("Você não tem acesso à área interna").
- `admin@clube.test` (interno) em `/portal` recebe **403** ("Área exclusiva de associados").
- Testes `AuthorizeTest` (5 casos de área) e `HttpKernelTest` (`/portal` sem sessão → 401) cobrem a regra.

> Credenciais de **desenvolvimento** do usuário de portal: ver `src/Kernel/Database/Seeder.php` (criadas pelo `db:seed`, junto de um associado de demonstração). Troque em produção.

## Próximos passos
Expor, quando a Fase 2 chegar, inscrições em eventos e reservas **do próprio associado** no painel; e a situação de mensalidade **via integração** com o sistema financeiro atual (fora do MVP).
