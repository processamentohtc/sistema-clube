# Sistema do Harmonia Tênis Clube

Sistema de gestão do clube de tênis, construído sobre um **framework próprio em PHP** (PSR + DDD + data-driven). Uso interno + acesso externo (associados, parceiros, convidados).

> **Especificação funcional** (o que o sistema faz): `processamentohtc/especificacao-sistema`.
> **Documentação técnica do framework**: [`framework-docs/`](framework-docs/README.md).

## Estado
**MVP completo: Core + Associados + Portal + Auditoria + API + LGPD/acessibilidade.** Funcionando de ponta a ponta: persistência (SQLite, PostgreSQL ou MariaDB), login por sessão **e token Bearer (API)**, **RBAC central em banco**, **auditoria obrigatória/automática/imutável em banco separado** com **tela de consulta**, o **cadastro de associados** (titular + dependentes + categorias, com **edição**, **exclusão lógica** e **consentimento LGPD**), o **portal do associado** (externo, isolado, escopo por dono, com **exportação dos próprios dados**), a **API REST** (`/api/v1/associados`, token Bearer), a página pública de **Privacidade** e um layout com **baseline de acessibilidade** (skip-link, foco visível, reduced-motion). Mensalidades/financeiro ficam fora do escopo (sistema externo).

**Fase 2:** **Eventos**, **Inscrições** (associado pelo portal e convidado por link) e **Pagamentos** da taxa. O pagamento funciona com um provedor **simulado**, aceito só em desenvolvimento; o provedor real ainda será escolhido ([ADR 0004](framework-docs/adr/0004-pagamento-por-porta-e-adaptador.md)).

**Próximos passos:** ver o [planejamento](framework-docs/planejamento.md).

## Requisitos
- PHP 8.3+ (testado em 8.5) · Composer
- Dev/testes usam **SQLite** (zero setup). Produção: PostgreSQL (recomendado) ou MariaDB 10.11+, trocando `DB_DSN` no `.env` ([ADR 0007](framework-docs/adr/0007-banco-substituivel.md)).

> No Windows, se o PHP CLI não tiver `openssl`/`curl`, rode o Composer como
> `php -d extension=openssl -d extension=curl <caminho do composer.phar> install`.

## Rodar
```bash
composer install
composer preparar    # cria o .env, as tabelas e os dados de demonstração
composer serve       # http://127.0.0.1:8080
```

- Páginas públicas: `/`, `/privacidade` (Política de Privacidade); login em `/entrar`.
- Área interna: `/associados` (exige login + acesso operacional + permissão).
- Portal do associado: `/portal` (exige login vinculado a um associado).
- Auditoria: `/auditoria` (interna, somente leitura, permissão `auditoria.ver`).
- Tarefas automáticas: agende `php bin/console tarefas:rodar` a cada minuto. É o único agendamento ([detalhes](framework-docs/modulos/tarefas.md)).
- API de integração: `GET /api/v1/associados` (envie `Authorization: Bearer <token>`).
- **Credenciais de dev** (admin, associado de portal, conta/token de integração): ver `src/Modules/Identidade/Infrastructure/ContasDeDemonstracao.php`. Em produção elas são recusadas: crie a primeira conta com `php bin/console conta:administrador`.
- **Criar um módulo:** `php bin/console modulo:criar` e o [roteiro](framework-docs/criar-um-modulo.md).

### API (token Bearer)
```bash
php bin/console api:token integracao@clube.test "Integração"   # gera um token (mostrado uma vez)
curl -H "Authorization: Bearer <token>" http://127.0.0.1:8080/api/v1/associados
```

## Verificar
```bash
composer verificar             # tudo: estilo, análise, testes e smoke (o GitHub roda o mesmo e ainda abre as telas em tamanho de celular)
composer test                  # só os testes
php bin/console app:sobre      # ambiente + módulos ativos
```

## Publicar
Siga [framework-docs/instalar.md](framework-docs/instalar.md). Depois, [operar](framework-docs/operar.md): backup, atualização e problemas. `php bin/console ambiente:conferir --pela-internet` diz se o servidor está pronto.

## Arquitetura (resumo)
- **Monólito modular**: núcleo em `src/Kernel`, bounded contexts em `src/Modules`.
- **Pipeline HTTP** PSR-15: erros → roteamento → autenticação → auditoria → autorização (**negar por padrão**) → verificação de origem (CSRF) → despacho.
- **DI** PSR-11 (PHP-DI), **eventos** PSR-14, **log** PSR-3 (Monolog), templates Twig.
- **Auditoria** e **RBAC** no núcleo (obrigatórios).

Mais detalhes e como criar um módulo: [`framework-docs/convencoes.md`](framework-docs/convencoes.md).

## Licença
MIT — ver [LICENSE](LICENSE). O nome e o logotipo do Harmonia Tênis Clube (`public/assets/identidade/`) são do clube e não fazem parte da licença.
