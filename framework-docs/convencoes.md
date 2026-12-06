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

## Nomes e estilo
- **PSR-12** (verificado por `composer cs`).
- **PSR-4**: namespace `Clube\` → `src/`.
- Código do domínio em português do negócio (Associado, Mensalidade); termos técnicos do framework em inglês quando for padrão da linguagem (Repository, Middleware).
- `declare(strict_types=1)` em todo arquivo PHP.

## Eventos
- **Eventos de domínio**: fato de negócio (`AssociadoCadastrado`). Disparados pelos casos de uso.
- A **auditoria** assina esses eventos no núcleo — não chame auditoria à mão.
- Entre módulos, comunique-se por evento, nunca chamando a classe de outro módulo direto.
