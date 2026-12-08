# Planejamento do framework — fundação evolutiva

> **Para quem continua o projeto (pessoa ou IA, em qualquer máquina):** este é o plano vigente. A tabela de fases abaixo diz onde paramos. Atualize-a no **mesmo commit** que conclui cada fase.

## Situação das fases

| Fase | Entrega | Situação |
|---|---|---|
| **E0** | Auditar acessos negados e limitar tentativas de login | ✅ concluída em 08/12/2026 |
| **E1** | Independência de máquina e travas automáticas | ⏳ próxima |
| **E2** | Toda entrada é hostil | planejada |
| **E3** | Banco de dados substituível | planejada |
| **E4** | Vários meios de autenticação | planejada |
| **E5** | Interface em Bootstrap 5 local | planejada |
| **E6** | Camada de integração e sistema legado (Delphi 7) | planejada; depende das [perguntas em aberto](#perguntas-em-aberto) |

Depois da E6 (ou da E5, se as respostas sobre o legado demorarem), segue a Fase 3 do produto: quadras, reservas e notificações.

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
**Doctrine DBAL** por baixo dos repositórios atuais (sem ORM), migrations independentes de banco e a **mesma bateria de testes em SQLite e PostgreSQL**. Produção recomendada: PostgreSQL.

### 3. Vários meios de autenticação — [ADR 0008](adr/0008-meios-de-autenticacao.md)
Separar **provar quem é** (senha, chave de acesso, facial...), **manter a sessão** e **o que pode fazer** (RBAC, que não muda). Cada meio é um adaptador. Biometria facial: preferir **chaves de acesso (passkeys)**, em que o rosto nunca sai do aparelho da pessoa.

### 4. Integrações e legado — [ADR 0009](adr/0009-integracoes-e-legado.md)
Camada de tradução entre os sistemas (*anti-corruption layer*). O domínio fala em termos do clube; um adaptador traduz para o legado. Cada informação tem **um único dono**. A troca passa por filas com repetição segura, e nenhum sistema cai porque o outro caiu.

### 5. Bootstrap 5 local — [ADR 0010](adr/0010-bootstrap-local.md)
Arquivos minificados **dentro do repositório**, sem CDN. As telas usam **componentes Twig**, não classes soltas.

### 6. Independência de máquina e travas para IA — [ADR 0011](adr/0011-independencia-de-maquina.md)
Integração contínua no GitHub a partir de clone limpo, preparação com um comando e testes de arquitetura.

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

### E2 — Toda entrada é hostil
- `Kernel\Entrada`: leitura tipada, normalização, limites e erros por campo; contrato `Regra` para regras reutilizáveis.
- Objetos de valor compartilhados: e-mail, telefone, nome.
- Converter todos os controllers. Trava: teste que proíbe `getParsedBody`, `getQueryParams` e superglobais fora da `Entrada`.
- Limite de envios nos formulários públicos, com o `LimiteDeTentativas` da E0.
- Cabeçalhos de segurança (tipo de conteúdo, enquadramento, referência); limite de tamanho da requisição; avisos do PHP vão para o log, nunca para a tela.
- **Pronto quando:** uma bateria de entradas maliciosas passa por todos os formulários sem erro 500, aviso na tela ou dado corrompido.

### E3 — Banco substituível
- DBAL na `Connection`; relógio da aplicação (PSR-20) no lugar de `datetime('now')`.
- Migrations refeitas a partir de uma base única.
- Repositórios e auditoria testados em SQLite e PostgreSQL na integração contínua.
- **Pronto quando:** trocar `DB_DSN` para PostgreSQL basta para o sistema funcionar.

### E4 — Meios de autenticação
- Contrato `MeioDeAutenticacao`; senha vira o primeiro adaptador.
- Tabela `credenciais` (uma pessoa, vários meios) no lugar de `usuarios.senha_hash`.
- Reaproveitar o limite de tentativas e os eventos de entrada criados na E0; exigência de segundo fator configurável por papel.
- Recuperação de senha depende de envio de e-mail (Notificações).
- **Pronto quando:** um meio fictício de teste entra sem alterar nenhum arquivo do núcleo. Chave de acesso e facial entram depois, como adaptadores.

### E5 — Interface em Bootstrap 5
- Arquivos locais com versão e integridade registradas; tema do clube (cores, fonte, contraste AA).
- Componentes: página, navegação, campo com erro, botão, tabela, aviso, confirmação.
- Converter as telas por módulo; eliminar `style` e `onsubmit` embutidos; ligar a CSP restrita a `'self'`.
- **Pronto quando:** o sistema funciona sem internet externa, em celular, com teclado e zoom de 200%.

### E6 — Integração e legado
- **Base, sem depender das respostas:** contratos no domínio, tabela de vínculo entre identificadores, filas de saída e entrada, adaptador **simulado** e tela de acompanhamento.
- **Transporte, depois das respostas:** adaptador real, primeiro só leitura.
- **Pronto quando:** com o legado fora do ar, o sistema segue funcionando e sincroniza sozinho na volta.

## Perguntas em aberto

Nenhuma bloqueia E0–E5.

**Sistema em Delphi 7**
1. Qual banco ele usa (Firebird, SQL Server, Paradox, outro) e qual a versão?
2. O clube tem o **código-fonte** e alguém que consiga compilar uma versão nova?
3. Que informações precisam ser trocadas, em que direção e com que frequência?
4. Ele roda só na rede do clube? O sistema novo ficará na mesma rede ou hospedado fora?
5. É o mesmo sistema que hoje controla as mensalidades?

**Reconhecimento facial**

6. É para **entrar no sistema** ou para **liberar catraca/portaria**? São soluções diferentes.
7. Já existe equipamento ou fornecedor?

**Operação**

8. Onde o sistema será hospedado em produção?

## Riscos

| Risco | Como reduzimos |
|---|---|
| Passar meses na fundação sem entregar valor | fases curtas e independentes; dá para intercalar com o produto a partir da E2 |
| Abstração que não serve quando o caso real chega | cada contrato nasce com dois adaptadores (real e simulado/de teste) |
| Legado mais limitado do que o previsto | transporte só é escolhido após as respostas; a base não depende dele |
| Biometria é dado pessoal **sensível** (LGPD, art. 5º, II, e art. 11) | nunca guardar imagem do rosto; sempre oferecer alternativa; avaliação jurídica antes |
| Sessões de IA divergirem do padrão | travas automáticas da E1 e este documento |
