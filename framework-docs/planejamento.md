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
| **E5** | Interface em Bootstrap 5 local, celular primeiro | ✅ concluída em 09/12/2026; falta usar um leitor de tela e um iPhone de verdade |
| **E6** | Base de integração, pronta para o legado (Delphi 7 + Firebird) | ✅ concluída em 08/12/2026; sem conexão real, por decisão do clube |
| **E7** | Pronto para publicar, no clube ou fora | ✅ concluída em 08/12/2026; falta o clube escolher onde hospedar |
| **E8** | Módulos completos em si mesmos | ✅ concluída em 08/12/2026 |

**A fundação está concluída.** Agora dependem do clube: a hospedagem, o provedor de pagamento e um iPhone para teste.

## Fase 3 do produto

| Etapa | Entrega | Situação |
|---|---|---|
| **F3.1** | [Quadras](modulos/quadras.md) e [reservas](modulos/reservas.md): reserva pelo portal, agenda da equipe, bloqueios e regras ajustáveis | ✅ concluída em 09/12/2026; regras e quadras reais à espera do clube |
| **F3.2** | Mensagens e avisos internos ([ADR 0017](adr/0017-mensagens-e-avisos-internos.md)): avisar quem teve a reserva ou a inscrição cancelada | a fazer; depende dos responsáveis por setor |
| **F3.3** | Avisos fora do sistema (e-mail, WhatsApp, notificação no celular) | a fazer; depende do provedor |

**Entregue na F3.1**
- Associado: escolhe o dia e um horário livre, confirma, vê a reserva no início do portal e cancela dentro do prazo. Na barra do portal, Reservas entrou no lugar de Inscrições, que foi para dentro de Eventos.
- Equipe: agenda do dia por quadra, reservar por quem ligou, bloquear para aula ou manutenção, cancelar com motivo, regras.
- **O banco impede dupla reserva**, por meia hora ocupada ([ADR 0023](adr/0023-reservas-sem-dupla-ocupacao.md)).
- O gerador de módulos passou a escrever os fatos no feminino quando pedido ("QuadraAlterada").
- **Verificado:** `ReservasTest` e `QuadrasTest` nos três bancos; fluxos no navegador com o associado e a secretaria; treze regras desligadas de propósito, uma a uma, todas acusadas (entre elas, o banco sem a ocupação por meia hora).
- **Não verificado:** o uso com as quadras e as regras reais do clube.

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
- **Ficou para depois:** `'unsafe-inline'` na política de conteúdo sai na E5 (já saiu, na E5.1); CAPTCHA só se o limite de envios não bastar; leitura de arquivos enviados, quando houver.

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
> Direção visual **aprovada** pelo clube: [alinhamento visual](alinhamento-visual.md) e [ADR 0014](adr/0014-celular-primeiro.md). A auditoria detalhada também ([ADR 0015](adr/0015-auditoria-detalhada.md), guarda de 5 anos).

Cada etapa é publicada sozinha, com as telas conferidas em tamanho de iPhone no motor do Safari. O teste em um aparelho de verdade foi adiado: o clube não tem um agora.

| Etapa | Entrega | Quem percebe |
|---|---|---|
| **E5.1** Base | Bootstrap local, tema do clube, estrutura da página, navegação, componentes (cartão/tabela, campo com **olho na senha**, botão, aviso, confirmação) e testes de celular. Design system, identidade do Harmonia e **todas** as telas no padrão. **Concluída** | todos |
| **E5.2** Associado e convidado | desenho dos fluxos de eventos, inscrição, pagamento, comprovante, meus dados; telas de "sessão encerrada", "não encontrado" e erro; ícone para a Tela de Início. **Concluída** | quem mais usa celular |
| **E5.3** Equipe | desenho dos fluxos de associados, eventos, inscritos e pagamentos; busca e páginas nas listas. **Concluída** | secretaria e diretoria |
| **E5.4** Auditoria | registro afetado, antes e depois, ações sensíveis, período, histórico do registro, exportação, menos ruído (ADR 0015) e a tela nova. **Concluída** | diretoria |
| **E5.5** Fechamento | revisão de teclado, contraste medido e leitor de tela; o VoiceOver depende de um iPhone. **Concluída** | todos |

**Entregue na E5.1**
- Bootstrap 5.3.9 e ícones no repositório, com origem, licença e hash em `public/assets/vendor/versoes.json`.
- Tema (`clube.css`), comportamentos (`clube.js`), componentes Twig e menu montado pelos módulos (`Navegacao`). Como usar: [convenções](convencoes.md#telas).
- Olho em todo campo de senha, sem a tela pedir.
- Testes em navegadores de verdade (`tests/celular`), no motor do Safari e no do Chrome, com fotos de 20 telas em 4 aparelhos guardadas por 14 dias em cada verificação do GitHub.
- **Corrigido no caminho:** a pergunta antes de excluir era um script montado com o nome da pessoa. Com um apóstrofo no nome ("D'Ávila"), a exclusão acontecia **sem perguntar**; com um nome malicioso, o navegador executaria código. Não há mais script dentro das telas, e a política de conteúdo agora os proíbe.
- **Design system** ([guia](design-system.md), [ADR 0016](adr/0016-identidade-e-design-system.md)), a pedido do clube: cantos, cores e medidas em um lugar só, campos apenas como componentes e testes que medem cada tela. Corrige os campos de dependente sem canto arredondado. O navegador agora recusa qualquer estilo ou script fora dos arquivos do sistema.
- **Identidade do Harmonia Tênis Clube:** logotipo, ícone, nome e cores do site.

**Entregue na E5.2**
- **Uma decisão por tela**, cada uma com endereço próprio: eventos → evento → inscrição → pagamento. Depois de pagar, a pessoa volta à própria inscrição.
- **Início do portal** mostra o que importa agora: o que falta pagar, as inscrições e os eventos abertos. Qualquer módulo pode pôr cartões ali (`DestaquesDoPortal`).
- **Convidado:** comprovante com o próximo passo e botão para guardar o link. A equipe envia o convite pelo "Compartilhar" do celular.
- **Recusas com saída:** sessão encerrada, acesso negado, página inexistente e falha usam a mesma tela (`PaginaDeErro`), com um botão. Quem precisa entrar volta para a tela que queria.
- **Datas como se fala:** "quinta, 7 de janeiro, às 9h".
- **Tela de Início:** ícone, nome e manifesto, com a explicação no início do portal.
- **Testes** percorrem inscrição, pagamento recusado, pagamento aprovado e cancelamento no motor do Safari.
- **Corrigido no caminho:** a página inicial pública era um texto técnico de exemplo; eventos já realizados continuavam em "Próximos eventos"; dava para cancelar inscrição de evento que já aconteceu.

**Entregue na E5.3**
- **Achar a pessoa** por nome, CPF, telefone, e-mail ou dependente, com filtro por situação. Eventos: os próximos primeiro, os anteriores separados, busca por título ou local.
- **O trabalho da secretaria com os inscritos**, que não existia: inscrever quem ligou, confirmar quem pagou no balcão, chamar da lista de espera, cancelar, ver o contato do convidado e baixar a planilha ([módulo Inscrições](modulos/inscricoes.md#a-equipe)).
- **Publicar** com um toque; a ficha do evento resume inscritos, pagamentos e devoluções a avaliar.
- **Resposta a cada ação:** "Associado cadastrado.", "Alterações salvas.", em todos os cadastros e no gerador de módulos.
- **Para os próximos módulos:** `Recados`, `t.filtros`, `t.telefone`, `t.email`, `data-repetir`, `Pagina::de` e busca com várias palavras.
- **Corrigido no caminho:** inscrições canceladas contavam como vaga ocupada na tela de inscritos; a pessoa era orientada a "procurar a secretaria", que não tinha como confirmar o pagamento; a lista de espera não andava.

**Entregue na E5.4** ([módulo Auditoria](modulos/auditoria.md))
- **O que mudou:** todo evento de domínio traz o registro afetado e o antes e depois de cada campo. O histórico está a um toque da ficha.
- **Quem olhou:** a consulta à ficha de um associado diz de quem era e entra no histórico dele.
- **Motivo obrigatório** para excluir associado e para cancelar ou excluir evento.
- **Menos ruído:** abrir uma tela comum não é mais registrado, e cada alteração gera um registro só.
- **Adulteração aparece:** registros encadeados e `auditoria:conferir`. **Guarda de 5 anos:** `auditoria:descartar`.
- **Tela nova:** período, busca, módulo e só o que merece atenção; planilha e PDF, com a exportação também registrada.
- **Para os próximos módulos:** `Fato`, `Justificativa`, `Planilha`, `t.historico()` e a tela comum que pede o motivo. O gerador já cria tudo isso.
- **Corrigido no caminho:** o CPF completo aparecia nas frases; salvar sem mudar nada contava como alteração; dava para cancelar um evento sem querer, trocando uma opção do formulário.

**Entregue na E5.5** ([acessibilidade](acessibilidade-e-lgpd.md#acessibilidade))
- Todas as telas percorridas só com o teclado e medidas pela axe-core, a cada envio, em quatro aparelhos.
- **Corrigido:**
  - o contorno do foco **não aparecia** nos botões principais nem nos campos. O Bootstrap o apagava, e a documentação dizia o contrário;
  - a sessão terminava em 24 minutos, sem aviso, e quem preenchia um formulário longo perdia tudo;
  - o recado de "salvo" era mostrado, mas não dito pelo leitor de tela; um envio recusado deixava a pessoa no alto da página, sem saber o que houve;
  - com o teclado, um botão podia ficar atrás da barra inferior; o botão Menu não respondia à barra de espaço; fechar uma pergunta perdia o lugar na página;
  - o asterisco de campo obrigatório não era explicado.
- **Verificado:** sete defeitos postos de propósito, todos acusados.

**Ainda não existe:** aviso por e-mail de que a inscrição foi confirmada (depende de Notificações) e "continuar conectado". No ícone da Tela de Início, a pessoa pode precisar entrar de novo.

- **Pronto quando:** o sistema funciona sem internet externa; nenhuma tela rola para o lado em 320 px; o associado se inscreve e paga em um iPhone usando uma mão; teclado e zoom de 200% funcionam.

#### Quando houver um iPhone
O que o teste automático não alcança. Quinze minutos bastam:
- [ ] Mostrar a senha sem o teclado fechar; preenchimento com Face ID.
- [ ] Barra inferior com o teclado aberto e ao rolar a página.
- [ ] Letra ampliada nos Ajustes do aparelho.
- [ ] VoiceOver nas telas de entrar, eventos e inscrição.
- [ ] Adicionar à Tela de Início (a partir da E5.2).

### E6 — Base de integração
- Porta no domínio para a **situação das mensalidades**, tabela de vínculo entre identificadores, filas com repetição segura, adaptador **simulado** e roteiro para ligar o Firebird.
- **Fora desta fase:** qualquer conexão com o sistema em Delphi.
- **Pronto quando:** o portal mostra a situação vinda do simulado; com ele "fora do ar", mostra a última conhecida e se atualiza sozinho na volta.
- **Entregue:**
  - [tarefas automáticas](modulos/tarefas.md): fila no próprio banco, que repete sozinha o que falhou e chama uma pessoa quando não adianta ([ADR 0020](adr/0020-tarefas-automaticas.md)). Um só agendamento no servidor, para tudo;
  - [mensalidades](modulos/mensalidades.md) no portal e na ficha, com "Conferir agora" para o balcão;
  - [módulo Legado](modulos/legado.md), com a tradução e o simulador, e vínculos entre a chave de lá e a nossa;
  - [roteiro](ligar-o-legado.md) para ligar o sistema em Delphi, com as perguntas a fazer.
- **De quebra:** a conferência diária da auditoria e o descarte após 5 anos passaram a rodar sozinhos, e o administrador é avisado se algo falhar.
- **Verificado:** mais de um dia com o outro sistema fora do ar, e a volta sem ninguém mexer; quatro processos disputando a fila nos três bancos; cada proteção contra mostrar a dívida de outra pessoa desligada de propósito, e o teste acusando.
- **Falta o clube decidir:** quando ligar o real e o que muda para quem está em atraso. Hoje, nada é restrito.

### E7 — Pronto para publicar
- **E7.1 Usuários e papéis pela tela. ✅ concluída em 08/12/2026** ([ADR 0019](adr/0019-administracao-de-contas.md)):
  - contas da equipe e acesso de associados ao portal, com busca; desativar tira a pessoa na hora;
  - papéis e o que cada um permite; módulo novo aparece lá sozinho;
  - link de uso único para a pessoa criar a própria senha, na primeira vez ou se esqueceu;
  - ninguém dá o que não tem, nem muda o próprio acesso; administrador só com a confirmação da senha;
  - as telas deixaram de oferecer botões que a pessoa não pode usar (`pode()`).
  - **Corrigido no caminho:** associado excluído continuava com a conta do portal ativa; a auditoria guardava endereços secretos de convites e comprovantes, que abrem para quem os conhece.
- **E7.2 Publicar. ✅ concluída em 08/12/2026:**
  - **e-mail** ([ADR 0021](adr/0021-correio.md)): "esqueci minha senha", link direto à pessoa e avisos à dona da conta;
  - **endereço oficial** com HTTPS obrigatório, e área da equipe limitável à rede do clube;
  - **`ambiente:conferir`**, que recusa configuração insegura e abre o próprio endereço como um visitante; em produção, repete todo dia;
  - **backup diário, cifrado e conferido** ([ADR 0022](adr/0022-backup.md)), com os dois bancos em um arquivo que volta em qualquer banco suportado;
  - guias de [instalação](instalar.md) e de [operação](operar.md), e modelos em `implantacao/`;
  - cópia LGPD completa; resumo semanal da auditoria fora do servidor; registros do servidor web sem endereços secretos.
- **Verificado:** o GitHub segue o guia em uma máquina limpa a cada envio: instala em modo de produção com nginx, PostgreSQL e HTTPS, recebe o e-mail, procura segredos nos registros, expõe arquivos de propósito para ver se a conferência acusa e recupera tudo de um backup.
- **Não verificado:** um servidor de e-mail real, o acesso de fora da rede do clube (túnel ou porta no roteador) e Windows Server. Dependem do lugar escolhido.

### E8 — Módulos completos em si mesmos
O clube avisou que virão muitos módulos ainda não previstos e pediu para fechar o máximo da fundação no início. Antes, criar um módulo obrigava a mexer em arquivos comuns a todos: permissões, ligações, auditoria, tabelas, telas e exemplos de teste.

- **Entregue:**
  - cada módulo completo na própria pasta, com a diferença entre **instalado** e **ligado** ([ADR 0018](adr/0018-modulos-completos.md)); os 11 existentes foram convertidos;
  - `php bin/console modulo:criar`, que entrega um cadastro funcionando e aprovado em todas as verificações;
  - [roteiro](criar-um-modulo.md) do pedido à publicação;
  - busca sem acento e páginas para qualquer lista, e 23 ícones a mais;
  - [módulo Setores](modulos/setores.md), com os sete do clube, o primeiro feito com o gerador;
  - `conta:administrador`, para a primeira conta de uma instalação.
- **Corrigido no caminho:** os dados de demonstração, que têm senhas conhecidas, podiam ser criados em produção; as categorias de associado só existiam neles.
- **Verificado:** dois módulos fictícios, um deles com acento e várias palavras no nome, foram criados e ligados. O código deles passou sem retoque; a bateria revelou um teste do menu que qualquer módulo novo quebraria, e ele foi corrigido. Um terceiro módulo fictício é criado, usado pela tela e apagado em cada verificação.

## Respostas do clube (08/12/2026)

| Pergunta | Resposta | Efeito no plano |
|---|---|---|
| Banco do sistema em Delphi 7 | **Firebird** | cuidados específicos no ADR 0009 |
| Ele controla as mensalidades? | **Sim** | primeiro uso da integração: consultar a situação do associado |
| Integrar agora? | **Não.** Deixar preparado e documentado | E6 entrega só a base, com adaptador simulado |
| Para que serve o facial? | **Confirmar que é o associado ou dependente** em uma ação (pedido no cardápio digital, inscrição), sem senha. Não é catraca; sem fornecedor; biblioteca no próprio servidor, sem guardar a foto | porta própria, separada do login (ADR 0012) |
| Onde será hospedado? | **Ainda não definido**; no clube ou fora, com acesso externo dos associados nos dois casos | nova fase E7 (ADR 0013) |
| Identidade visual? | Logotipos enviados; **seguir o site** harmoniatenisclube.com.br | [design system](design-system.md) e ADR 0016 |
| Quem testa no iPhone? | **Ninguém por enquanto**; testar só no tamanho de iPhone | teste no aparelho adiado (ADR 0014) |
| Mensagens entre quem? | **E-mails internos, não chat:** sistema → usuários, entre usuários e, pouco, secretaria ↔ associado | ADR 0017, na Fase 3 |
| Auditoria: antes e depois, por quanto tempo? | **5 anos** (o usual no clube é 1) | ADR 0015, feito na E5.4 |
| Setores? | Secretaria, Portaria, Limpeza, Cozinha, Bar, Manutenção e Quadras, **podendo criar outros**. Responsáveis depois | módulo Setores pronto (E8); faltam os responsáveis |
| Módulo de Compras? | **Talvez, mais tarde.** Virão muitos módulos: a fundação precisa ser sólida, padronizada e bem documentada | fase E8, concluída |

### Perguntas em aberto
Nenhuma bloqueia as etapas planejadas. Responder quando o assunto começar:

1. **Delphi:** qual a versão do Firebird? Há código-fonte e quem compile? Que dados, além das mensalidades, e com que frequência?
2. **Facial:** a confirmação será no celular da pessoa ou em um equipamento do clube (totem, tablet)? No celular, a chave de acesso resolve sem o clube guardar biometria.
3. **Mensagens:** responsáveis por setor e anexos ([lista](adr/0017-mensagens-e-avisos-internos.md#a-confirmar-com-o-clube)).
4. **Quadras e reservas:** quais são as quadras, piso e horário de cada uma; quanto dura uma reserva; com quantos dias de antecedência; quantas por pessoa; até quando cancelar; se convidados jogam e se pagam; se alguma categoria tem regra própria; se quem está em atraso ou suspenso pode reservar; se há horários fixos de aula. Hoje valem suposições, ajustáveis pela tela ([reservas](modulos/reservas.md#regras)).

## Riscos

| Risco | Como reduzimos |
|---|---|
| Passar meses na fundação sem entregar valor | fases curtas e independentes; dá para intercalar com o produto a partir da E2 |
| Abstração que não serve quando o caso real chega | cada contrato nasce com dois adaptadores (real e simulado/de teste) |
| Legado mais limitado do que o previsto | transporte só é escolhido quando a integração começar; a base não depende dele |
| Biometria é dado pessoal **sensível** (LGPD, art. 5º, II, e art. 11) | nunca guardar a foto; o código do rosto também é sensível e fica cifrado e separado; sempre oferecer alternativa; avaliação jurídica antes (ADR 0012) |
| Sessões de IA divergirem do padrão | travas automáticas da E1 e este documento |
