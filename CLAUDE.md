# CLAUDE.md — Sistema de Gestão do Harmonia Tênis Clube

Este arquivo orienta qualquer sessão do Claude Code (em qualquer máquina com acesso a este
repositório) a continuar o projeto **no mesmo padrão**, sem depender de memória local.

> **Leia também, neste repo:** `README.md`, `framework-docs/README.md`, `framework-docs/convencoes.md`
> e os ADRs em `framework-docs/adr/`. O *o que* construir vem da especificação funcional, no repo
> separado `processamentohtc/especificacao-sistema` (privado) — em especial `docs/17-mvp.md` (§3 = Fase 2)
> e `docs/18-ordem-de-construcao.md`.
>
> **Onde paramos e o que fazer agora:** `framework-docs/planejamento.md` (tabela de fases).
> **Telas:** celular primeiro, com iPhone como referência (ADR `0014`, aprovado). **Antes de mexer em qualquer tela, leia `framework-docs/design-system.md`.**
> **Módulo novo:** siga `framework-docs/criar-um-modulo.md` e comece por `php bin/console modulo:criar`. Virão muitos:
> prefira resolver na base comum a resolver em um módulo só.

---

## 1. O que é

Sistema de gestão do **Harmonia Tênis Clube**: uso interno (secretaria/diretoria) + acesso externo de
associados, parceiros e convidados. Construído **do zero**, em **clean-room** a partir do estudo do ERP
**LivreOS** (AGPL-3.0) — **nenhum código copiado**. Este repositório é **MIT** e **privado**.

## 2. Diretrizes NÃO-NEGOCIÁVEIS (tratar como requisito de primeira classe)

1. **Tudo privado por padrão** — negar por omissão. Acesso só com permissão explícita (RBAC central no banco).
2. **Auditoria obrigatória, automática e imutável** — em **banco separado**, append-only, com **descrição
   legível para leigos**. Nenhuma operação sensível fica de fora, e não depende de o programador "lembrar".
3. **Arquitetura modular real** — desligar um módulo **não** pode afetar o núcleo.
4. **UX para público leigo e idoso** (meta **WCAG 2.1 AA**) e **linguagem refinada** (público classe A):
   sem jargão de TI para o usuário final; mensagens que ajudam, não culpam; feedback de estado sempre.
5. **Eficiência/offline com feedback** — ver `especificacao-sistema/docs/14` §5 (ainda em baseline; ver §8 aqui).
6. **Mensalidades/financeiro estão FORA do escopo** — ficam no sistema atual + banco. No futuro, só **integração** de consulta.
7. **Toda entrada é hostil** (ADR `0006`) — formulário, URL, cabeçalho, JSON, arquivo, provedor e sistema legado.
   Leia **só** com `Kernel\Entrada` (exemplo em `framework-docs/convencoes.md`); escape na saída conforme o destino.
   Nunca use `|raw` nem monte SQL com texto. Rota de escrita nova exige um exemplo em `tests/Modules/<Nome>/exemplos.php`.
8. **O que vem de fora entra por porta e adaptador** (ADRs `0004`, `0008`, `0009`, `0012`) — provedor, meio de login, confirmação
   facial, legado em Delphi 7/Firebird (**não integrar ainda**; a base está pronta, com simulador: `framework-docs/ligar-o-legado.md`). O domínio nunca conhece o formato do outro sistema, e todo adaptador tem um simulado para desenvolver.
9. **O banco pode mudar** (ADR `0007`) — SQLite, PostgreSQL e MariaDB, todos testados. SQL padrão e migrations
   com `Esquema`/`Tabela`; horário vem da aplicação (`Carimbo`).
10. **Bootstrap 5 local, sem CDN** (ADR `0010`) — e **design system obrigatório** (ADR `0016`): a tela só monta componentes; cor, canto e medida
    nascem no bloco VALORES de `clube.css`. Nada de `style=`, `<script>`, `<input>` ou `<select>` na tela.
    Todo campo de senha ganha o botão de mostrar sozinho.
11. **Nada depende de uma máquina** (ADR `0011`) — sem caminhos absolutos; decisões e estado ficam no repositório;
    cada fase termina com push nos dois repositórios. Serve hospedado no clube ou fora (ADR `0013`).

## 3. Stack e arquitetura

- **PHP 8.3+**, **framework próprio e enxuto** sobre bibliotecas consagradas (Composer). Monolito **modular**.
- **DDD** por módulo: `Domain / Application / Infrastructure / Presentation`.
- **PSRs:** PSR-4, PSR-7/15/17 (nyholm), PSR-11 (PHP-DI, autowiring), PSR-14 (eventos), PSR-3 (Monolog), PSR-12.
- **Libs:** nikic/fast-route, php-di/php-di, nyholm/psr7, twig/twig, monolog, vlucas/phpdotenv, symfony/console.
- **Persistência:** Doctrine **DBAL** com data-mappers `Sql*Repository` (sem ORM); **SQLite** em dev/testes;
  migrations em PHP, independentes de banco.
- **Pipeline HTTP:** CabecalhosDeSeguranca → ErrorHandler → ExigirEnderecoOficial → Routing → Authenticate → AuditAccess → LimitarTamanho → Authorize → VerificarOrigem (CSRF, ADR `0005`) → Dispatcher.
- **Autenticação:** meios plugáveis (`MeioDeAutenticacao`; hoje, senha argon2id) que abrem uma sessão, **e** token
  **Bearer** para API (hash SHA-256, revogável). Ver `framework-docs/modulos/identidade.md`.
- **Autorização:** middleware `Authorize`, áreas `interno` × `portal` × `conta` × `api`, "negar por padrão".
  A separação interno × portal vive no **acesso operacional** (coluna `operacional` em `usuarios`).

## 4. Estrutura do repositório

```
bin/            console (symfony/console) e smoke.php
config/         modulos.php (módulos ligados), auditoria.php (banco separado), etc.
database/       migrations da base antiga; as novas ficam na pasta de cada módulo
public/         front controller; assets/ = tema (clube.css), comportamentos (clube.js) e terceiros (vendor/)
resources/views twig comum (layout, menus, componentes); as telas ficam na pasta de cada módulo
implantacao/    modelos para o servidor: nginx, agendamento e .env de produção (guia em framework-docs/instalar.md)
src/Kernel/     núcleo: Http, Auth, Audit, Database, Tarefas, Correio, Backup, Ambiente, Integracao, Console, Support
src/Shared/     objetos de valor usados por mais de um módulo (Cpf, Dinheiro)
src/Modules/    Site, Identidade, Associados, Portal, Eventos, Inscricoes, Pagamentos, Auditoria, Api, Setores, Mensalidades, Legado, Tarefas, Quadras, Reservas, Hello, DesignSystem (só em desenvolvimento)
tests/          PHPUnit; tests/Arquitetura = regras do projeto na forma de teste; tests/celular = telas em navegadores e tests/ensaio = instalação completa (só no GitHub)
framework-docs/ guia, convenções, ADRs, docs por módulo
```

Cada módulo é uma pasta **completa** (ADR `0018`): rotas, permissões, ligações, tabelas, telas e frases da auditoria. É ligado em
`config/modulos.php`. **Módulo desligado não afeta os outros** (diretriz 3). Nada de um módulo vai para arquivo comum.

## 5. Como rodar

```
composer install
composer preparar               # cria .env, migrations dos dois bancos e dados de demonstração
composer serve                  # http://127.0.0.1:8080
```

Comandos do console: `modulo:criar`, `db:migrate` (tabelas e permissões), `db:seed` (demonstração, só em desenvolvimento),
`conta:administrador` (primeira conta), `tarefas:rodar` (tudo o que é automático; agendar a cada minuto), `ambiente:conferir` (pronto para publicar?),
`backup:chave|fazer|conferir|restaurar`, `correio:testar`, `legado:simular` (mensalidades, só em desenvolvimento),
`auditoria:conferir` (adulteração), `auditoria:descartar` (mais de 5 anos), `api:token <email> "<rótulo>"`, `app:sobre`.

> **Ambiente Windows / PHP 8.5 (observação desta base):** o CLI pode subir sem `openssl`/`curl`.
> O **Composer** precisa das duas (`curl` é obrigatório no 8.5) e os **testes** precisam de `openssl`.
> Se o `php.ini` do CLI não as habilita, passe na linha de comando, ex.:
> `php -d extension=openssl -d extension=curl <composer.phar> install` e `php -d extension=openssl -d extension=sodium vendor/bin/phpunit`.
> Sem `sodium`, os testes de backup são pulados. A bateria inteira leva mais de 10 minutos no Windows: rode em segundo plano ou deixe para o GitHub.
> Em outro ambiente, apenas garanta `ext-openssl` e `ext-curl` habilitadas.

## 6. Portões de qualidade (rodar antes de entregar)

```
composer verificar   # estilo + PHPStan + PHPUnit + smoke: tudo precisa passar
```

- O **GitHub repete isso a cada push**, em clone limpo, com PHP 8.3 e 8.5, nos três bancos e com as telas em 4 aparelhos. Depois do push, confira com `gh run list`.
  A fase só está concluída com a verificação verde.
- **Teste de `tests/Arquitetura` falhou?** Corrija o código, não o teste. As listas de pendências só diminuem.

- **PHPStan sem supressões:** proibido `@phpstan-ignore`, baseline ou casts só para calar o analisador — `phpstan.neon` força o nível. Corrija a causa.
- **Validar ponta a ponta** (navegador + curl) as mudanças com efeito de acesso/segurança/LGPD.

## 7. Regras de auditoria (ao criar/alterar comportamento)

- Escrita de dados e acesso a dado pessoal/sensível **devem** gerar registro — isso já acontece
  automaticamente via `AuditAccess` (acessos) e eventos de domínio (`DomainEvent` + `AuditSubscriber`).
  **Não** espalhe gravação de auditoria manual pelas telas.
- Todo `DomainEvent` entra na trilha sozinho, com uma **frase legível** e um `fato()`: registro afetado, antes e depois, se é sensível (ADR `0015`).
  CPF só mascarado; senha, código e credencial **nunca**. Regras em `framework-docs/convencoes.md#auditoria`.
- Tela que mostra dado de uma pessoa: a operação da rota **termina em "dados pessoais"**, senão a abertura não é registrada.
- A trilha é **encadeada**: nunca altere `Corrente::COLUNAS` nem grave em `registros_auditoria` fora do `AuditStore`.
- A auditoria grava em **banco separado** (`config/auditoria.php` / `AUDIT_DB_DSN`) e **nunca** pode
  derrubar a requisição (se o banco falhar, o registro vai para um arquivo). Ver ADR `0003`.
- A aplicação só **lê** a trilha (tela `/auditoria`, permissão `auditoria.ver`, só Administrador).

## 8. Estado atual e próximos passos

**MVP COMPLETO e verificado** (core + Associados + Portal + Auditoria + API Bearer + LGPD mínimo +
acessibilidade baseline). Detalhes em `especificacao-sistema/docs/17`.

**Fase 2 em andamento:**
- Módulo **Eventos** — cadastro interno (`/gestao/eventos`, permissões `eventos.*`) + **divulgação
  pública** (`/eventos`, só publicados), taxa por perfil (VO `Dinheiro` em centavos), exclusão lógica,
  auditoria. Ver `framework-docs/modulos/eventos.md`.
- Módulo **Inscrições** — (a) associado logado se inscreve pelo portal (`/portal/eventos`,
  `/portal/inscricoes`, área 'portal', **escopo por dono**): pendente (taxa > 0) / confirmada (gratuito) /
  lista de espera (vagas), cancelamento do próprio; (b) **convidado por token** — página **pública**
  `/convite/{token}` (sem conta) com consentimento LGPD e comprovante; o token vive em `eventos.token_convite`
  (gerenciado fora do `salvar()` do evento), gerado na gestão. A equipe (`inscricoes.editar`) inscreve
  associados, confirma quem pagou no balcão, chama da espera e cancela (`/gestao/eventos/{id}/inscricoes`, `/gestao/eventos/inscricao/{id}`). Ver `framework-docs/modulos/inscricoes.md`.

- Módulo **Pagamentos** — pagamento online da taxa: porta `GatewayPagamento` + provedor **simulado** (recusado fora
  de `APP_ENV=local/testing`). Só o **aviso autenticado** do provedor (`POST /pagamentos/aviso`) confirma; idempotente;
  pagamento e inscrição na mesma transação; dinheiro sem inscrição a confirmar → "Avaliar devolução" em
  `/gestao/eventos/{id}/pagamentos` (`pagamentos.ver`). Convidado paga pelo comprovante `/inscricao/{codigo}`.
  Ver `framework-docs/modulos/pagamentos.md` e ADR `0004`.

**633 testes** + PHPStan limpo + telas conferidas em navegadores com tamanho de celular.

> **Datas e CSRF:** fuso do clube em `APP_TIMEZONE`; momentos registrados pelo sistema são UTC (`Carimbo`). Nunca altere dados em
> rota `GET`. Ver `framework-docs/convencoes.md`.

> **Contas e papéis** (ADR `0019`): ninguém dá o que não tem nem muda o próprio acesso. A regra mora em `Autoridade`; nunca a
> contorne nem repita. Ao mexer nela, desligue cada regra de propósito e confirme que `AdministracaoDeContasTest` acusa.

> **Acessibilidade:** nunca apague o contorno do foco. Tela nova entra em `telas.json`, e os testes a percorrem com o teclado. Regras em `framework-docs/acessibilidade-e-lgpd.md#ao-criar-uma-tela`.

> **Resposta a cada ação:** `Recados::deixar('Alterações salvas.')` antes de redirecionar.

> **Trabalho fora da tela** é uma tarefa automática (ADR `0020`, `framework-docs/modulos/tarefas.md`): repetir não pode duplicar nada. Nunca crie outro agendamento.

> **Recusas:** em um controller, `throw new NaoEncontrado('...')`; a tela sai pronta. Nunca monte uma resposta 4xx à mão.

> Padrão de controller: o dispatcher passa o array de *vars* da rota como **2º argumento** da ação —
> métodos de rota recebem `array $vars = []`, não um outro tipo nessa posição.

**Fase 3 em andamento** (`framework-docs/planejamento.md`):
- Módulos **Quadras** (horário e duração de cada quadra) e **Reservas**: o associado reserva pelo portal (`/portal/reservas`); a equipe vê a agenda do dia (`/gestao/reservas`), reserva por quem ligou, bloqueia e cancela com motivo; regras em `/gestao/reservas/regras`. **O banco impede dupla reserva** por meia hora ocupada (ADR `0023`): nunca troque isso por uma conferência antes de gravar. Ver `framework-docs/modulos/reservas.md`.

**Lacunas conhecidas (antes de "uso real"):**
- UX de eficiência/offline (doc 14 §5) ainda em baseline (render no servidor, sem PWA/otimismo/skeleton).
- Acessibilidade: medida em todas as telas (axe-core, teclado, contraste, zoom). **Nenhum leitor de tela de verdade foi usado** (lista em `framework-docs/acessibilidade-e-lgpd.md`).
- Teste em um iPhone de verdade **adiado pelo clube**, que não tem um agora (lista em `planejamento.md`). Teste só no tamanho de iPhone.
- Direito ao esquecimento (anonimização) não implementado — hoje só exclusão lógica.
- API só leitura, um recurso; auditoria gravada na hora, sem fila.
- **Nada automático acontece sem `tarefas:rodar` agendado** no servidor (nem e-mail, nem backup).
- Mensalidades só com simulador; ninguém é restringido por atraso (o clube precisa decidir).
- Ninguém é avisado de evento cancelado, inscrição ou reserva cancelada, ou vaga que surgiu: depende de Notificações.
- Quadras e regras de reserva são suposições até o clube responder (perguntas em `planejamento.md`).
- E-mail só serve às contas (senha e avisos de acesso). Sem `CORREIO_DSN`, o link de senha é entregue por quem administra.
- Não ensaiado: servidor de e-mail real, acesso de fora da rede do clube e Windows Server.
- **Atrás de proxy, preencha `APP_PROXIES`**: sem isso, todos os visitantes contam como um só endereço.

**Falta para fechar a Fase 2:** adaptador do **provedor de pagamento real** (decisão do clube; sandbox primeiro,
credenciais só no ambiente — passo a passo no ADR `0004`).

**Próximo trabalho:** F3.2, **mensagens internas** no modelo do Adianti, não chat (ADR `0017`), começando por avisar quem teve a reserva ou a inscrição cancelada; depois F3.3, avisos fora do sistema. A publicação espera o clube escolher a hospedagem (`especificacao-sistema/docs/17` §3 e `docs/18`).

## 9. Segurança / operação

- **`ContasDeDemonstracao` (módulo Identidade) tem credenciais e um token FIXOS de dev** (ex.: `admin@clube.test`,
  token `clube_devtoken_...`). `db:seed` se recusa a criá-las fora de `APP_ENV=local/testing`; nunca afrouxe isso.
- **Ao mudar a instalação, mude os três juntos:** `framework-docs/instalar.md`, `implantacao/` e `tests/ensaio/instalar.sh`.
- Link em e-mail sai de `EnderecoOficial` (`APP_URL`), nunca do cabeçalho `Host`.
- Uso real ainda não começou; a instalação em modo de produção é ensaiada no GitHub, e a bateria roda em PostgreSQL e MariaDB. Limites em `config/autenticacao.php` e `config/seguranca.php`.
- Nunca enfraquecer os controles acima para "fazer funcionar": corrija a causa.

## 10. Fluxo de trabalho (padrão do projeto)

Ao concluir cada tarefa, **documentar tudo no GitHub**: atualizar `framework-docs/` (guia/convenções/ADR
e doc do módulo afetado), os READMEs, e a especificação no repo `especificacao-sistema` quando o
comportamento mudar. Depois **commitar e dar push nos dois repositórios**.
