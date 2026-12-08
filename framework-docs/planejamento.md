# Planejamento do framework — fundação evolutiva

> **Para quem continua o projeto (pessoa ou IA, em qualquer máquina):** este é o plano vigente. A tabela de fases abaixo diz onde paramos. Atualize-a no **mesmo commit** que conclui cada fase.

## Situação das fases

| Fase | Entrega | Situação |
|---|---|---|
| **E0** | Auditar acessos negados e limitar tentativas de login | ✅ concluída em 08/12/2026 |
| **E1** | Independência de máquina e travas automáticas | ✅ concluída em 08/12/2026 |
| **E2** | Toda entrada é hostil | ✅ concluída em 08/12/2026 |
| **E3** | Banco de dados substituível (SQLite, PostgreSQL e MariaDB) | ✅ concluída em 08/12/2026 |
| **E4** | Vários meios de autenticação | ✅ concluída em 08/12/2026 |
| **E5** | Interface em Bootstrap 5 local, celular primeiro | ⏳ em andamento: E5.1 publicada, falta o teste em um iPhone; próxima, E5.2 |
| **E6** | Base de integração, pronta para o legado (Delphi 7 + Firebird) | planejada; sem conexão real por enquanto |
| **E7** | Pronto para publicar, no clube ou fora | planejada; obrigatória antes do uso real |

Depois segue a Fase 3 do produto: quadras, reservas e notificações. Candidato a entrar nela: **Mensagens** entre associado e secretaria ([proposta](alinhamento-visual.md#chat-e-e-mail)), a confirmar com o clube. A E7 pode esperar até perto da publicação.

**Regra de toda fase:** testes e PHPStan limpos → documentação → commit e push nos dois repositórios → tabela acima atualizada. Nenhuma fase deixa o sistema quebrado no meio.

## De onde partimos (verificado no código em 08/12/2026)

| Tema | Hoje | Problema |
|---|---|---|
| Entrada | 8 pontos leem `getParsedBody()`/`getQueryParams()` direto e convertem com `(string)` | campo enviado como lista (`nome[]=x`) gera avisos internos do PHP, visíveis na tela; e-mail sem validação; sem limite de tamanho |
| Saída | Twig escapa tudo; nenhum `\|raw` | bom; falta impedir que alguém introduza |
| SQL | sempre com parâmetros | bom |
| Autenticação | `SessionAuth` junta conferir a senha, guardar a sessão e carregar o usuário | um segundo meio de entrar exigiria alterar o núcleo |
| Banco | `datetime('now')`, `INSERT OR IGNORE`, `AUTOINCREMENT`, `randomblob` em 7 classes e 6 migrations | só funciona em SQLite, apesar de aceitar outro DSN |
| Integração | porta + adaptador em Pagamentos (ADR 0004) | bom modelo, a ser generalizado |
| Telas | cerca de 260 linhas com `style="..."` | aparência repetida à mão; impede política de conteúdo (CSP) rígida |
| Outra máquina | tudo versionado, exceto segredos e bancos locais | nada confere automaticamente que um clone limpo funciona |

## Critérios que guiaram as decisões

1. **O projeto será escrito principalmente por IA.** Cada sessão começa sem memória das anteriores. Regra que só existe em texto acaba esquecida; regra que **quebra um teste** não. Por isso cada decisão vem com uma trava automática.
2. **Um caminho óbvio para cada coisa.** Duas formas de fazer o mesmo viram quatro.
3. **Abstrair onde a troca é certa, não onde é imaginável.** Meios de login, provedores, legado e banco vão mudar; merecem contrato. O resto fica concreto até precisar.
4. **Agora é o momento barato.** Não há dados de produção: dá para refazer migrations e o cadastro de senhas sem migrar ninguém.

## Decisões

Cada uma tem um ADR com as alternativas descartadas.

### 1. Toda entrada é hostil — [ADR 0006](adr/0006-entrada-hostil.md)
**Validar e normalizar na chegada; escapar na saída, conforme o destino.** Um leitor único (`Entrada`) entrega valores já tipados, com tamanho limitado e texto normalizado, ou erros por campo. Objetos de valor guardam a regra de negócio.

"Hostil" inclui tudo que vem de fora: formulário, URL, cabeçalho, cookie, JSON, arquivo, aviso de provedor, resposta de API e **dados do sistema legado**.

> **Por que não um filtro que "limpa" tudo automaticamente?** Porque ele estraga dados legítimos (senhas com `<`, sobrenomes como D'Ávila) e dá falsa segurança: o que é perigoso depende de onde o dado vai ser usado. O mesmo texto é inofensivo no banco e perigoso em uma planilha.

### 2. Banco substituível — [ADR 0007](adr/0007-banco-substituivel.md)
**Doctrine DBAL** por baixo dos repositórios atuais (sem ORM), migrations independentes de banco e a **mesma bateria de testes em SQLite, PostgreSQL e MariaDB**. Produção recomendada: PostgreSQL; MariaDB também atende.

### 3. Vários meios de autenticação — [ADR 0008](adr/0008-meios-de-autenticacao.md)
Separar **provar quem é** (senha, chave de acesso, facial...), **manter a sessão** e **o que pode fazer** (RBAC, que não muda). Cada meio é um adaptador. A **confirmação de identidade para uma ação** (inclusive por rosto) é uma porta separada — [ADR 0012](adr/0012-confirmacao-facial.md).

### 4. Integrações e legado — [ADR 0009](adr/0009-integracoes-e-legado.md)
Camada de tradução entre os sistemas (*anti-corruption layer*). O domínio fala em termos do clube; um adaptador traduz para o legado. Cada informação tem **um único dono**. A troca passa por filas com repetição segura, e nenhum sistema cai porque o outro caiu.

O legado usa **Firebird** e controla as mensalidades. A integração fica preparada, sem conexão real por enquanto.

### 5. Bootstrap 5 local — [ADR 0010](adr/0010-bootstrap-local.md)
Arquivos minificados **dentro do repositório**, sem CDN. As telas usam **componentes Twig**, não classes soltas.

### 6. Independência de máquina e travas para IA — [ADR 0011](adr/0011-independencia-de-maquina.md)
Integração contínua no GitHub a partir de clone limpo, preparação com um comando e testes de arquitetura.

### 7. Hospedagem no clube ou fora — [ADR 0013](adr/0013-hospedagem-flexivel.md)
O mesmo código nos dois casos, sempre com HTTPS e um só endereço. A área interna pode ser limitada à rede do clube.

## Fases em detalhe

A ordem evita retrabalho: travas primeiro, porque protegem o resto; banco antes de autenticação, porque esta cria tabelas; entrada antes de interface, porque os formulários novos mostram erros por campo.

### E0 — Correção imediata
- Registrar na auditoria os acessos negados (401/403).
- Limitar tentativas de login, já atrás de um contrato que a E4 reaproveita.
- **Pronto quando:** tentativa negada aparece em `/auditoria`; senhas em sequência são bloqueadas por um tempo, com mensagem clara; ninguém consegue trancar a conta de outra pessoa para sempre.
- **Entregue:** `AuditAccess` antes do `Authorize`, registrando também falhas (500); `LimiteDeTentativas` (5 por conta e endereço, 50 por endereço, em 15 minutos — `config/autenticacao.php`); caso de uso `Entrar`, com entrada realizada e recusada na trilha; `APP_PROXIES` para identificar o visitante atrás de proxy.
- **Ficou para a E2:** limitar também os formulários públicos (inscrição de convidado).

### E1 — Independência de máquina e travas
- GitHub Actions: instalar do zero, migrar, semear, testes, PHPStan e smoke a cada push.
- `composer preparar` (copia `.env`, migra e semeia) e `composer verificar` (todos os portões).
- `.gitattributes` com fim de linha único; remover caminhos de uma máquina específica da documentação.
- Testes de arquitetura: domínio não conhece HTTP nem PDO; nada de `|raw`; nenhuma rota `GET` altera dados; módulo desligado não quebra os outros.
- `Dinheiro` e `Cpf` vão para `src/Shared`, porque já são usados por mais de um módulo.
- **Pronto quando:** o GitHub mostra a verificação verde, partindo de um clone limpo.
- **Entregue:** verificação em PHP 8.3 e 8.5 (`.github/workflows/verificar.yml`), com busca de falhas conhecidas nas dependências; `composer preparar` e `composer verificar`; 26 testes em `tests/Arquitetura`, conferidos com 16 violações propositais, todas detectadas.
- **Para as próximas fases:** `RegrasDeCodigoTest` tem duas listas de pendências que só podem diminuir. A E2 zerou a de entrada direta (6 arquivos); a E3, a de SQL exclusivo do SQLite (14 arquivos).

### E2 — Toda entrada é hostil
- `Kernel\Entrada`: leitura tipada, normalização, limites e erros por campo; contrato `Regra` para regras reutilizáveis.
- Objetos de valor compartilhados: e-mail, telefone, nome.
- Converter todos os controllers. Trava: teste que proíbe `getParsedBody`, `getQueryParams` e superglobais fora da `Entrada`.
- Limite de envios nos formulários públicos, com o `LimiteDeTentativas` da E0.
- Cabeçalhos de segurança (tipo de conteúdo, enquadramento, referência); limite de tamanho da requisição; avisos do PHP vão para o log, nunca para a tela.
- **Pronto quando:** uma bateria de entradas maliciosas passa por todos os formulários sem erro 500, aviso na tela ou dado corrompido.
- **Entregue:** `Kernel\Entrada` como única porta de leitura; `Email`, `Telefone` e `NomeDePessoa` em `src/Shared`; erros por campo nos formulários (`componentes/formulario.html.twig`); limite de inscrições públicas e de tamanho da requisição (`config/seguranca.php`); cabeçalhos de segurança em todas as respostas; avisos do PHP só no log. `EntradasHostisTest` ataca cada campo de cada rota de escrita com 18 conteúdos maliciosos. Contra o código anterior, a mesma bateria acusou 45 avisos internos e 2 falhas, uma delas com erro 500.
- **Ficou para depois:** `'unsafe-inline'` na política de conteúdo sai na E5 (o dos scripts já saiu, na E5.1); CAPTCHA só se o limite de envios não bastar; leitura de arquivos enviados, quando houver.

### E3 — Banco substituível
- DBAL na `Connection`; relógio da aplicação (PSR-20) no lugar do horário do banco.
- Migrations refeitas a partir de uma base única.
- Toda a bateria em **SQLite, PostgreSQL e MariaDB** (este a pedido do clube) na verificação do GitHub.
- **Pronto quando:** trocar `DB_DSN` basta para o sistema funcionar em outro banco.
- **Entregue:** `Connection`, `Esquema`, `Tabela`, `Migrator` e `Carimbo`; repositórios `Sql*`; `composer recriar`; regras de SQL portável no ADR 0007, com trava. O sistema foi usado de ponta a ponta no MariaDB trocando só as variáveis de ambiente.
- **Corrigido no caminho:** no servidor web, o arquivo `.env` vencia as variáveis reais do ambiente. Em uma hospedagem, o sistema usaria o banco errado sem avisar.
- **Também a pedido do clube:** aviso nas telas internas quando o limite de inscrições barra convidados. `AvisosInternos` serve a qualquer módulo que precise dar um recado à equipe.

### E4 — Meios de autenticação
- Contrato `MeioDeAutenticacao`; senha vira o primeiro adaptador.
- Tabela `credenciais` (uma pessoa, vários meios) no lugar de `usuarios.senha_hash`.
- Reaproveitar o limite de tentativas e os eventos de entrada criados na E0; exigência de segundo fator configurável por papel.
- Recuperação de senha depende de envio de e-mail (Notificações).
- Contrato `ConfirmacaoDeIdentidade` (ADR 0012), com senha como primeiro adaptador. Sem reconhecimento facial nesta fase.
- **Pronto quando:** um meio fictício de teste entra sem alterar nenhum arquivo do núcleo. Chave de acesso, PIN e facial entram depois, como adaptadores.
- **Entregue:** contratos `MeioDeAutenticacao` e `ConfirmacaoDeIdentidade`; senha como primeiro adaptador; tabela `credenciais`, com as senhas existentes migradas; entrada em etapas e segundo fator por papel; tela **Minha conta** com troca de senha, que encerra as sessões dos outros aparelhos. Dois meios fictícios, um deles em duas etapas, entraram só pela configuração. Ver [módulo Identidade](modulos/identidade.md).
- **Ficou para depois:** telas de administração de usuários (criar conta, papéis, redefinir senha), necessárias **antes do uso real**; "esqueci minha senha", que depende de e-mail; um segundo meio real.

### E5 — Interface em Bootstrap 5, celular primeiro
> Direção visual **aprovada** pelo clube: [alinhamento visual](alinhamento-visual.md) e [ADR 0014](adr/0014-celular-primeiro.md). A E5.4 ainda depende da aprovação do [ADR 0015](adr/0015-auditoria-detalhada.md) (prazo de guarda do antes e depois).

Cada etapa é publicada sozinha e só termina com teste em um iPhone de verdade.

| Etapa | Entrega | Quem percebe |
|---|---|---|
| **E5.1** Base | Bootstrap local, tema do clube, estrutura da página, navegação, componentes (cartão/tabela, campo com **olho na senha**, botão, aviso, confirmação) e testes de celular. Aplicada às telas de entrar, "Minha conta" e lista de associados. **Publicada** | todos |
| **E5.2** Associado e convidado | eventos, inscrição, pagamento, comprovante, meus dados; telas de "sessão encerrada", "não encontrado" e erro; ícone para a Tela de Início | quem mais usa celular |
| **E5.3** Equipe | associados, eventos, inscritos e pagamentos | secretaria e diretoria |
| **E5.4** Auditoria | registro afetado, antes e depois, ações sensíveis, período, histórico do registro, exportação, menos ruído (ADR 0015) e a tela nova | diretoria |
| **E5.5** Fechamento | fim dos estilos embutidos e do `'unsafe-inline'` deles, revisão com leitor de tela (VoiceOver), teclado e letra ampliada | todos |

**Entregue na E5.1**
- Bootstrap 5.3.9 e ícones no repositório, com origem, licença e hash em `public/assets/vendor/versoes.json`.
- Tema (`clube.css`), comportamentos (`clube.js`), componentes Twig e menu montado pelos módulos (`Navegacao`). Como usar: [convenções](convencoes.md#telas).
- Olho em todo campo de senha, sem a tela pedir.
- Testes em navegadores de verdade (`tests/celular`), no motor do Safari e no do Chrome, com fotos de 18 telas em 4 aparelhos guardadas por 14 dias em cada verificação do GitHub.
- **Corrigido no caminho:** a pergunta antes de excluir era um script montado com o nome da pessoa. Com um apóstrofo no nome ("D'Ávila"), a exclusão acontecia **sem perguntar**; com um nome malicioso, o navegador executaria código. Não há mais script dentro das telas, e a política de conteúdo agora os proíbe.

**Ainda falta na E5.1**
- [ ] Teste em um iPhone de verdade, por uma pessoa: entrar, mostrar a senha sem o teclado fechar, preenchimento com Face ID, trocar a senha, barra inferior e letra ampliada nos Ajustes.
- [ ] Cores e logotipo do clube. Os atuais são provisórios; a troca fica em `clube.css` e `icone.svg`.

**Encontrado para a E5.2:** quem abre uma tela sem ter entrado, ou depois que a sessão acaba, vê só uma frase em letra miúda, sem botão para entrar.

- **Pronto quando:** o sistema funciona sem internet externa; nenhuma tela rola para o lado em 320 px; o associado se inscreve e paga em um iPhone usando uma mão; teclado e zoom de 200% funcionam.

### E6 — Base de integração
- Porta no domínio para a **situação das mensalidades**, tabela de vínculo entre identificadores, filas com repetição segura, adaptador **simulado** e roteiro para ligar o Firebird.
- **Fora desta fase:** qualquer conexão com o sistema em Delphi.
- **Pronto quando:** o portal mostra a situação vinda do simulado; com ele "fora do ar", mostra a última conhecida e se atualiza sozinho na volta.

### E7 — Pronto para publicar
- Administração de usuários e papéis pela tela (hoje só o seed cria contas).
- `APP_URL`, HTTPS obrigatório em produção e área interna limitável por rede.
- Comando que confere o ambiente e recusa configuração insegura; seed de demonstração proibido em produção.
- Guias de instalação nos dois cenários (servidor no clube e hospedagem externa), com backup e restauração **testada**.
- **Pronto quando:** uma instalação de ensaio em cada cenário passa pela conferência e é acessada de fora da rede.

## Respostas do clube (08/12/2026)

| Pergunta | Resposta | Efeito no plano |
|---|---|---|
| Banco do sistema em Delphi 7 | **Firebird** | cuidados específicos no ADR 0009 |
| Ele controla as mensalidades? | **Sim** | primeiro uso da integração: consultar a situação do associado |
| Integrar agora? | **Não.** Deixar preparado e documentado | E6 entrega só a base, com adaptador simulado |
| Para que serve o facial? | **Confirmar que é o associado ou dependente** em uma ação (pedido no cardápio digital, inscrição), sem senha. Não é catraca; sem fornecedor; biblioteca no próprio servidor, sem guardar a foto | porta própria, separada do login (ADR 0012) |
| Onde será hospedado? | **Ainda não definido**; no clube ou fora, com acesso externo dos associados nos dois casos | nova fase E7 (ADR 0013) |

### Perguntas em aberto
Nenhuma bloqueia as fases planejadas. Responder quando o assunto começar:

1. **Delphi:** qual a versão do Firebird? Há código-fonte e quem compile? Que dados, além das mensalidades, e com que frequência?
2. **Facial:** a confirmação será no celular da pessoa ou em um equipamento do clube (totem, tablet)? No celular, a chave de acesso resolve sem o clube guardar biometria.

## Riscos

| Risco | Como reduzimos |
|---|---|
| Passar meses na fundação sem entregar valor | fases curtas e independentes; dá para intercalar com o produto a partir da E2 |
| Abstração que não serve quando o caso real chega | cada contrato nasce com dois adaptadores (real e simulado/de teste) |
| Legado mais limitado do que o previsto | transporte só é escolhido quando a integração começar; a base não depende dele |
| Biometria é dado pessoal **sensível** (LGPD, art. 5º, II, e art. 11) | nunca guardar a foto; o código do rosto também é sensível e fica cifrado e separado; sempre oferecer alternativa; avaliação jurídica antes (ADR 0012) |
| Sessões de IA divergirem do padrão | travas automáticas da E1 e este documento |
