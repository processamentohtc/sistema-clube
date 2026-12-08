# Módulo Portal (do associado)

Área **externa autenticada** do sistema: o associado entra com login próprio e vê **apenas os seus dados**. É a contraprova da separação interno × externo exigida pelos docs 08 e 10 da especificação — e o segundo módulo de domínio depois de [Associados](associados.md).

## Princípios

- **Acesso operacional separado.** O usuário de portal tem `operacional = 0`: ele **não entra na área interna**. Um usuário interno (secretaria/admin) tem `operacional = 1` e **não entra no portal**. A regra vive no middleware `Authorize` (núcleo), não no módulo.
- **Escopo por dono.** O painel usa **sempre** o `associado_id` vinculado ao usuário logado (na sessão), **nunca** um id vindo da URL. Assim o associado jamais alcança o cadastro de terceiros.
- **Reaproveita o domínio de Associados.** O Portal não tem domínio próprio: lê pelas interfaces `AssociadoRepository` / `CategoriaRepository` já existentes. É só uma camada de apresentação com escopo restrito.

## Camadas (`src/Modules/Portal/`)
- **Presentation**: `PortalController` (`painel`, `meusDados`, `exportar`) e as telas `portal/inicio` e `portal/meus_dados`.
- O **início** mostra cartões que os outros módulos registram em `DestaquesDoPortal`, por ordem de urgência. O Portal não sabe de onde vêm; sem nenhum, diz que não há nada pendente.
- **PortalModule**: registra a rota declarando `['area' => 'portal']`.

Sem `Domain`/`Application`/`Infrastructure` próprios — de propósito: a fonte da verdade continua no módulo Associados.

## Rotas
| Método | Caminho | Área | Quem entra |
|--------|---------|------|-----------|
| GET | `/portal` | `portal` | usuário logado **vinculado a um associado** |
| GET | `/portal/meus-dados` | `portal` | idem; cadastro, dependentes e privacidade |
| GET | `/portal/meus-dados.json` | `portal` | idem; cópia dos dados (LGPD) |

A rota **não** declara permissão RBAC: pertencer ao portal (ter `associado_id`) já é a autorização. O RBAC central governa a **área interna**; o portal é governado pelo vínculo com o associado.

## Como a separação é imposta (`Authorize`, núcleo)

```
público            → passa
sem usuário        → 401
área 'portal'      → exige associado_id (senão 403 "Esta área é exclusiva dos associados.")
área 'interno'     → exige operacional = 1 (senão 403 "Esta área é exclusiva da equipe do clube.")
                     + permissão RBAC, se a rota declarar uma
```

Ao entrar, a pessoa vai para a tela que tinha pedido ou, sem isso, para o primeiro item do menu dela (`Navegacao::inicioDe`): a equipe, em geral, em `/associados`; o associado, em `/portal`.

## Verificado de ponta a ponta
- `carlos@clube.test` (portal) entra e vê o próprio cadastro + dependentes, com a navegação do **Portal** (sem links internos).
- O mesmo usuário em `/associados` recebe **403**.
- `admin@clube.test` (interno) em `/portal` recebe **403**.
- Testes `AuthorizeTest` (5 casos de área) e `HttpKernelTest` (`/portal` sem sessão → 401) cobrem a regra.

> Credenciais de **desenvolvimento** do usuário de portal: ver `src/Kernel/Database/Seeder.php` (criadas pelo `db:seed`, junto de um associado de demonstração). Troque em produção.

## Próximos passos
Reservas do próprio associado no início, quando o módulo existir; e a situação de mensalidade **via integração** com o sistema financeiro atual (fora do MVP).
