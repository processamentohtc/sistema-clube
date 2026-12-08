# Módulo Inscrições (Fase 2)

Inscrições em eventos pelo **associado logado** (portal) e pelo **convidado por token** (público, sem conta), mais a **visão de gestão** dos inscritos. Assenta sobre o módulo **Eventos** (usa `Evento` e o VO `Dinheiro`) e sobre **Associados** — sem reimplementar nada.

## O que entra
- **Portal do associado** (área externa, escopo por dono): próximos eventos → o evento, com **inscrever-se** → a inscrição, com o próximo passo (**pagar** ou **cancelar**). Cada tela tem uma decisão e um endereço.
- **Convidado por token** (página **pública** por token, sem conta): o evento gera um link compartilhável; o convidado preenche nome/contato + **consentimento LGPD** e recebe um comprovante.
- **Gestão interna**: lista de inscritos de um evento (associados e convidados) + **gerar/regenerar** o link de convite.
- O **pagamento online** da taxa (converte *pendente* em *confirmada*) é do módulo [Pagamentos](pagamentos.md).

## Domínio (DDD)
- **`Inscricao`** (agregado): liga `eventoId` a `associadoId` (**anulável** — nulo em inscrição de convidado) ou a um `DadosConvidado`, com o **valor congelado** (snapshot da taxa no ato), a situação e o consentimento LGPD do convidado. `pertenceA(associadoId)` sustenta o escopo por dono; `ehConvidado()` distingue os dois.
- **`DadosConvidado`** (VO): nome (obrigatório) + e-mail/telefone (opcionais) do convidado sem conta.
- **`SituacaoInscricao`** (enum): `pendente | confirmada | cancelada | lista_espera`. `estaAtiva()` = não cancelada (conta vaga).
- **Eventos de domínio**: `InscricaoRealizada`, `InscricaoConfirmada` e `InscricaoCancelada` — auditados automaticamente (dado pessoal/cancelamento são sensíveis, doc 15 §5).
- **`InscricaoRepository`** (contrato): `salvar`, `porId`, `doAssociado`, `doEvento`, `existeAtivaDoAssociado`, `contarAtivasDoEvento`, `cancelar`, `porCodigo`, `confirmarPendente` (só muda se estiver pendente).
- O **token de convite** vive no `Evento` (coluna `token_convite`), gerenciado **fora** do `salvar()` do evento (`EventoRepository::porToken` / `definirTokenConvite`) — assim editar o evento nunca apaga o link já compartilhado.

## Aplicação (regras de negócio)
- **`InscreverAssociado`**: evento existente e **com inscrições abertas** (`Evento::inscricoesAbertas`); recusa **duplicidade** (inscrição ativa do mesmo associado); **vagas** esgotadas → **lista de espera**; taxa **gratuita confirma**, taxa paga fica **pendente**. Congela o valor (taxa de associado).
- **`InscreverConvidado`**: idem para convidado (sem conta), com a **taxa de convidado**; **consentimento LGPD obrigatório** (dado pessoal coletado no formulário público). Registra o momento do consentimento. Há um limite de inscrições por hora vindas da mesma rede (ver abaixo).
- **`GerarTokenConvite`** (gestão): gera/regenera um token de alta entropia (`cvt_` + 32 hex); regenerar **invalida** o link anterior.
- **`CancelarInscricao`**: **escopo por dono** — recusa cancelar inscrição de outro associado (posse no domínio, não só na URL); recusa recancelar.

## Infraestrutura
`SqlInscricaoRepository` (data-mapper). Estrutura em **`0001_base.php`** (tabela, `associado_id` anulável, valor em centavos, `cancelado_em`; FKs para `eventos`/`associados`, SQLite com `foreign_keys` ligado); convidado (`eventos.token_convite` com valor único; colunas de convidado + `consentimento_em` em `inscricoes`).

## Apresentação
- `PortalInscricaoController` (área `portal`): `/portal/eventos`, `/portal/eventos/{id}`, `POST .../inscrever`, `/portal/inscricoes`, `/portal/inscricoes/{id}`, `POST .../cancelar`. Usa **sempre** o associado do usuário logado; inscrição de outra pessoa responde 404, como se não existisse. `AgendaDoAssociado` monta os dados dessas telas e os cartões do início do portal.
- Evento some da agenda no dia seguinte ao do início. Depois disso, a inscrição vai para "Anteriores" e não pode mais ser cancelada pelo portal.
- `ConviteController` (**público** por token): `GET /convite/{token}` (formulário) e `POST /convite/{token}` (inscreve → redireciona ao comprovante). `GET /inscricao/{codigo}` é o **comprovante permanente** do convidado: código próprio, não adivinhável, restrito àquela inscrição. Link inválido → página "Convite indisponível" (404).
- `InscricaoGestaoController` (área interna, `inscricoes.ver`): `GET /gestao/eventos/{id}/inscricoes`; `POST /gestao/eventos/{id}/convite` gera o link (permissão `eventos.editar`).
- Views: `inscricoes/portal_eventos`, `portal_evento`, `portal_minhas`, `portal_inscricao`, `componentes` (situação e próximo passo, iguais para associado e convidado), `gestao_lista` (coluna Tipo: Associado/Convidado) e `convite/{formulario,comprovante,indisponivel}`; seção "Link de convidados" na ficha do evento.

> **Nota de padrão:** o dispatcher passa o array de *vars* da rota como 2º argumento da ação. Métodos de rota recebem `array $vars = []`; a tela mostrada de novo com um erro sai de um método privado (`telaDoEvento`/`telaDaInscricao`).

## Evento grande no Wi-Fi do clube
Por proteção, o sistema aceita **30 inscrições de convidado por hora vindas da mesma rede**. Todos os que estão no Wi-Fi do clube contam como **uma rede só**. A 31ª pessoa na mesma hora é barrada.

- **Antes de um evento grande:** aumente `INSCRICOES_PUBLICAS_POR_HORA` no `.env` (ex.: `300`). Vale na hora, sem reiniciar nem publicar de novo. Se o servidor guardar a configuração em variável de ambiente, altere lá.
- **O que a pessoa barrada vê:** a sugestão de usar a internet do celular, aguardar ou procurar a secretaria. O que ela digitou não se perde.
- **O que a equipe vê:** um aviso no topo de todas as telas internas, com o evento, a quantidade de tentativas barradas, o horário da última e o que fazer. Ele some 24 horas depois da última tentativa.
- Associados não são afetados: eles se inscrevem pelo portal, com login.
- Atrás de um proxy, `APP_PROXIES` precisa estar preenchido. Sem isso, **todos** os visitantes contam como uma rede só.

## Auditoria
Inscrição e cancelamento geram eventos de domínio auditados no **banco separado** (ex.: *"Inscrição no evento 'Torneio de Verão' foi realizada (situação: Aguardando pagamento)."*), atribuídos ao associado. Acessos às telas também entram na trilha.

## Verificado
Portal: inscrição por **POST real** (Pendente, taxa > 0), **"já inscrito"** barra duplicidade, cancelar. Convidado: link gerado na gestão → página pública por token (anônimo) → formulário com LGPD → **comprovante** (Roberto Lima, R$ 80, Pendente); link inválido → "Convite indisponível" (404). Gestão: "2 de 32 vagas" com Carlos (Associado) e Roberto (Convidado). Auditoria registrou as duas inscrições no banco separado (a do convidado como **anônimo**). Testes: `InscricaoTest` + `ConviteTest` (token resolve/regenera-invalida, convidado com/sem consentimento, gratuito/pago, prazo, lista de espera) — suíte total **73 testes**, PHPStan limpo, smoke OK.
