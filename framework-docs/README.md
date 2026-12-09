# Framework do Clube — documentação

Framework próprio em **PHP** (PSR + DDD + data-driven) que sustenta o sistema do clube de tênis. Esta pasta documenta o **próprio framework** — necessário porque o sistema terá **integração com outro sistema** no futuro.

> Especificação funcional do sistema (clube): repositório `processamentohtc/especificacao-sistema`. Aqui fica a parte **técnica/engenharia**.

## Índice
- **[Criar um módulo](criar-um-modulo.md)** — roteiro do pedido à publicação, com o comando que cria o esqueleto.
- **[Instalar](instalar.md)** e **[Operar](operar.md)** — servidor, HTTPS, backup, restauração, atualização e problemas.
- [Convenções](convencoes.md) — estrutura de pastas, telas, rotas, entrada, banco e as regras que viraram teste.
- [Integração](integracao.md) — API, autenticação de máquina e consulta a outros sistemas. [Ligar o sistema em Delphi](ligar-o-legado.md).
- [Acessibilidade e LGPD](acessibilidade-e-lgpd.md) — o que é garantido, como é testado e o que só uma pessoa confere; consentimento, política e cópia dos dados.
- [Módulo Associados](modulos/associados.md) — primeiro módulo de domínio (referência).
- [Módulo Identidade](modulos/identidade.md) — entrar por vários meios, segundo fator, conta própria, e administração de usuários e papéis.
- [Módulo Portal](modulos/portal.md) — área externa do associado (escopo por dono, isolamento interno × portal).
- [Auditoria](modulos/auditoria.md) — trilha obrigatória e automática em banco separado: antes e depois, histórico, corrente contra adulteração, guarda de 5 anos.
- [Módulo Api](modulos/api.md) — API REST de integração com token Bearer.
- [Módulo Eventos](modulos/eventos.md) — Fase 2: cadastro de eventos + divulgação pública (base de Inscrições/pagamento).
- [Módulo Inscrições](modulos/inscricoes.md) — Fase 2: inscrição do associado logado (portal) e do convidado por token (público) + visão de inscritos (gestão).
- [Módulo Setores](modulos/setores.md) — os setores do clube; modelo de cadastro simples.
- [Módulo Pagamentos](modulos/pagamentos.md) — Fase 2: pagamento online da taxa de evento (porta para o provedor + simulado para desenvolvimento).
- [Tarefas automáticas](modulos/tarefas.md) — o que o sistema faz sozinho: fila, rotinas e o único agendamento do servidor.
- [Módulo Quadras](modulos/quadras.md) e [Módulo Reservas](modulos/reservas.md) — Fase 3: quadras com horário, reserva pelo portal, agenda da equipe e regras ajustáveis ([ADR 0023](adr/0023-reservas-sem-dupla-ocupacao.md)).
- [Módulo Mensalidades](modulos/mensalidades.md) e [Módulo Legado](modulos/legado.md) — a situação das mensalidades, que é do sistema em Delphi (hoje, simulado).
- **[Planejamento](planejamento.md)** — fases da fundação evolutiva, decisões e perguntas em aberto. **Comece por aqui para continuar o projeto.**
- **[Design system](design-system.md)** — cores, medidas e componentes das telas. Exemplos vivos em `/design-system`.
- **[Alinhamento visual](alinhamento-visual.md)** — a análise das referências do clube que levou a ele.
- [ADR](adr/) — registro de decisões de arquitetura.

## Requisitos
- PHP 8.3+ (testado em 8.5)
- Composer

## Começar
```bash
composer install
composer preparar             # .env, tabelas e dados de demonstração
composer serve                # sobe em http://127.0.0.1:8080
```

Verificações rápidas:
```bash
composer verificar            # tudo o que o GitHub confere a cada push
composer test                 # só os testes
php bin/console app:sobre     # mostra ambiente e módulos ativos
```

## Como o core funciona (resumo)
1. `public/index.php` chama `Application::bootstrap()`: carrega `.env`, a configuração (`config/`), monta o **container** (PSR-11) e registra a **auditoria** e os **módulos**.
2. Uma requisição vira objeto **PSR-7** e passa por um **pipeline de middlewares** (PSR-15): cabeçalhos de segurança → erros → roteamento → autenticação → **auditoria de acesso** → limite de tamanho → **autorização (negar por padrão)** → **verificação de origem (CSRF)** → despacho.
3. O **despacho** resolve o controller do módulo pelo container e o executa; a resposta volta pelo pipeline e é emitida.
4. **Eventos** (PSR-14) desacoplam auditoria, notificações e a conversa entre módulos.

## Estado atual
Pronto: kernel (container, pipeline HTTP, roteamento, eventos), middlewares (erros, autenticação por sessão, autorização *negar por padrão* com separação **interno × portal**, auditoria), **persistência** (Doctrine DBAL + migrations + seed, testada em SQLite, PostgreSQL e MariaDB), **RBAC central em banco**, **auditoria automática e imutável em banco separado** (acessos + eventos de domínio, com descrição legível e S.O./navegador/dispositivo) + **tela de consulta**, CLI (`db:migrate`, `db:seed`, `app:sobre`), módulo de exemplo `Hello`, módulo **Identidade** (login com redirecionamento por tipo de usuário), módulo **Associados** (cadastro + edição + exclusão lógica), módulo **Portal** (área externa do associado, isolada e com escopo por dono), módulo **Auditoria** (consulta), **API de integração** (token Bearer + `/api/v1/associados`), página pública de **Privacidade** (módulo `Site`) e o **mínimo de LGPD** (consentimento no cadastro, exportação de dados) sobre um layout com **baseline de acessibilidade** (skip-link, foco visível, reduced-motion). Telas em **Bootstrap 5 local, celular primeiro**, todas no [design system](design-system.md). Testes (PHPUnit, 633, + PHPStan limpo + navegadores com tamanho de celular) e smoke test cobrindo o fluxo.

Com o MVP completo, a **Fase 2 está em andamento**: módulo **Eventos** (cadastro + divulgação pública, taxa por perfil, exclusão lógica) e módulo **Inscrições** — o associado logado se inscreve pelo portal (escopo por dono; pendente/confirmada/lista de espera; cancelamento) **e o convidado se inscreve por link público por token** (sem conta, com consentimento LGPD e comprovante); a equipe inscreve, confirma, chama da espera, cancela e gera o link de convite. O módulo **Pagamentos** cobra a taxa online e confirma a inscrição pelo aviso autenticado do provedor — hoje com provedor **simulado**, só para desenvolvimento. Tudo auditado. Refinamentos ainda pendentes: auditoria assíncrona (fila), escrita via API. **Falta na Fase 2:** adaptador do provedor de pagamento real (escolha do clube). Ver `modulos/eventos.md`, `modulos/inscricoes.md`, `modulos/pagamentos.md`, `adr/` e a especificação (docs 10, 14, 15, 16 e 17).
