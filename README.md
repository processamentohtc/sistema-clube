# Sistema do Clube de Tênis

Sistema de gestão do clube de tênis, construído sobre um **framework próprio em PHP** (PSR + DDD + data-driven). Uso interno + acesso externo (associados, parceiros, convidados).

> **Especificação funcional** (o que o sistema faz): `processamentohtc/especificacao-sistema`.
> **Documentação técnica do framework**: [`framework-docs/`](framework-docs/README.md).

## Estado
**Esqueleto (core) do framework** — kernel funcionando de ponta a ponta com um módulo de exemplo. Ainda sem persistência e sem login real (próximos passos do MVP: módulo Associados, RBAC em banco, auditoria em banco separado).

## Requisitos
- PHP 8.3+ (testado em 8.5) · Composer

## Rodar
```bash
composer install
cp .env.example .env
composer serve      # http://127.0.0.1:8080
```

Páginas de exemplo: `/` e `/hello/{nome}` (públicas).

## Verificar
```bash
composer smoke                 # testa o core sem servidor
composer test                  # PHPUnit
php bin/console app:sobre      # ambiente + módulos ativos
```

## Arquitetura (resumo)
- **Monólito modular**: núcleo em `src/Kernel`, bounded contexts em `src/Modules`.
- **Pipeline HTTP** PSR-15: erros → roteamento → autenticação → autorização (**negar por padrão**) → auditoria → despacho.
- **DI** PSR-11 (PHP-DI), **eventos** PSR-14, **log** PSR-3 (Monolog), templates Twig.
- **Auditoria** e **RBAC** no núcleo (obrigatórios).

Mais detalhes e como criar um módulo: [`framework-docs/convencoes.md`](framework-docs/convencoes.md).

## Licença
MIT — ver [LICENSE](LICENSE).
