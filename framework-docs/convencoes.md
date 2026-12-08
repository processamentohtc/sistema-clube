# Convenções

## Estrutura de pastas
```
public/        ponto de entrada (index.php) e assets
config/        configuração (data-driven): app.php, container.php
src/Kernel/    o framework (não é domínio): Http, Container, Config, Events, Auth, Rbac, Audit, Module, Console, Support
src/Shared/    Shared Kernel do domínio (VOs comuns: CPF, Dinheiro, Email...)
src/Modules/   bounded contexts (Hello, Associados, ...)
resources/views/  templates Twig
storage/       logs, cache, uploads
tests/         unit (domínio), integração (casos/repos), e2e (fluxos)
framework-docs/  esta documentação
```

## Camadas de um módulo (DDD)
Cada módulo em `src/Modules/<Nome>/` tem:
```
Domain/          entidades, objetos de valor, agregados, eventos de domínio, interfaces de repositório (PHP puro)
Application/     casos de uso (um por intenção), DTOs, handlers
Infrastructure/  repositórios concretos (ORM), gateways, mapeamentos
Presentation/    controllers (web/api), rotas, permissões declaradas
```
**Regra da dependência:** aponta para dentro. O `Domain` não conhece framework, banco nem HTTP.

## Criar um módulo
1. Crie `src/Modules/<Nome>/` com as camadas acima.
2. Crie a classe do módulo implementando `ModuleInterface` (veja `Modules/Hello/HelloModule.php`): declare rotas, ouvintes de evento e (no MVP) permissões.
3. Adicione a classe em `config/app.php` na lista `modules`.
4. Pronto — o núcleo carrega. Remover da lista desativa sem afetar nada.

## Rotas
Declaradas no `register()` do módulo via `RouteCollector`:
```php
$routes->get('/associados', [AssociadoController::class, 'index'], ['permission' => 'associados.ver']);
$routes->get('/evento/{slug}', [EventoPublicoController::class, 'show'], ['public' => true]);
```
- Sem `public` nem permissão satisfeita ⇒ **negado** (regra "negar por padrão").
- `['public' => true]` ⇒ página aberta (sem login).
- `['permission' => '<modulo>.<acao>']` ⇒ exige a permissão no RBAC central.
- `['origem_externa' => true]` ⇒ dispensa a verificação de origem (CSRF). Só para rotas de máquina que conferem a autenticidade por outro meio ([ADR 0005](adr/0005-csrf-por-verificacao-de-origem.md)).
- Alteração de dados **nunca** em rota `GET`: a proteção contra CSRF só age em métodos de escrita.

## Datas e fuso
- O fuso do clube vem de `APP_TIMEZONE` (padrão `America/Sao_Paulo`) e é aplicado na inicialização, qualquer que seja o do servidor.
- **Horários digitados** (início do evento, prazo de inscrição) são gravados e lidos na hora do clube.
- **Carimbos automáticos** do banco (`datetime('now')`) e a trilha de auditoria são **UTC**. Ao exibir um carimbo do banco, informe isso: `(valor ~ ' UTC')|date('d/m/Y H:i')`.

## Nomes e estilo
- **PSR-12** (verificado por `composer cs`).
- **PSR-4**: namespace `Clube\` → `src/`.
- Código do domínio em português do negócio (Associado, Mensalidade); termos técnicos do framework em inglês quando for padrão da linguagem (Repository, Middleware).
- `declare(strict_types=1)` em todo arquivo PHP.

## Eventos
- **Eventos de domínio**: fato de negócio (`AssociadoCadastrado`). Disparados pelos casos de uso.
- A **auditoria** assina esses eventos no núcleo — não chame auditoria à mão.
- Entre módulos, comunique-se por evento, nunca chamando a classe de outro módulo direto.
