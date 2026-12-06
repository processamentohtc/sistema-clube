# Módulo Inscrições (Fase 2)

Segundo incremento da **Fase 2**: o **associado logado** se inscreve em eventos pelo portal, e a **gestão** vê os inscritos de cada evento. Assenta sobre o módulo **Eventos** (usa `Evento` e o VO `Dinheiro`) e sobre **Associados** — sem reimplementar nada.

## O que entra neste incremento
- **Portal do associado** (área externa, escopo por dono): lista de eventos abertos, **inscrever-se**, **minhas inscrições** e **cancelar** a própria inscrição.
- **Gestão interna**: lista de inscritos de um evento (permissão `inscricoes.ver`).
- Fica para o **próximo incremento**: inscrição de **convidado por token** (sem conta) e **pagamento online** da taxa.

## Domínio (DDD)
- **`Inscricao`** (agregado): liga `eventoId` a `associadoId` (anulável — o convidado chega depois), com o **valor congelado** (snapshot da taxa no ato) e a situação. `pertenceA(associadoId)` sustenta o escopo por dono.
- **`SituacaoInscricao`** (enum): `pendente | confirmada | cancelada | lista_espera`. `estaAtiva()` = não cancelada (conta vaga).
- **Eventos de domínio**: `InscricaoRealizada` e `InscricaoCancelada` — auditados automaticamente (dado pessoal/cancelamento são sensíveis, doc 15 §5).
- **`InscricaoRepository`** (contrato): `salvar`, `porId`, `doAssociado`, `doEvento`, `existeAtivaDoAssociado`, `contarAtivasDoEvento`, `cancelar`.

## Aplicação (regras de negócio)
- **`InscreverAssociado`**: exige evento existente e **com inscrições abertas** (`Evento::inscricoesAbertas`); recusa **duplicidade** (inscrição ativa do mesmo associado); esgotadas as **vagas**, entra em **lista de espera**; taxa **gratuita confirma na hora**, taxa paga fica **pendente** (aguardando o pagamento do próximo incremento). Congela o valor.
- **`CancelarInscricao`**: **escopo por dono** — recusa cancelar inscrição de outro associado (posse verificada no domínio, não só na URL); recusa recancelar.

## Infraestrutura
`PdoInscricaoRepository` (data-mapper). Migration **0008_inscricoes** (tabela `inscricoes`, `associado_id` já **anulável** para acomodar o convidado sem reconstruir a tabela; valor em centavos; `cancelado_em`). FKs para `eventos` e `associados` (SQLite com `foreign_keys` ligado).

## Apresentação
- `PortalInscricaoController` (área `portal`): `/portal/eventos`, `POST /portal/eventos/{id}/inscrever`, `/portal/inscricoes`, `POST /portal/inscricoes/{id}/cancelar`. Usa **sempre** o associado do usuário logado.
- `InscricaoGestaoController` (área interna, `inscricoes.ver`): `GET /gestao/eventos/{id}/inscricoes`.
- Views: `inscricoes/portal_eventos`, `portal_minhas` (navegação de portal compartilhada em `_nav_portal`) e `gestao_lista`; link "Ver inscritos" na ficha do evento.

> **Nota de padrão:** o dispatcher passa o array de *vars* da rota como 2º argumento da ação. Métodos de rota recebem `array $vars = []`; mensagens de erro de re-render vão por métodos privados (`renderEventos`/`renderMinhas`).

## Auditoria
Inscrição e cancelamento geram eventos de domínio auditados no **banco separado** (ex.: *"Inscrição no evento 'Torneio de Verão' foi realizada (situação: Pendente)."*), atribuídos ao associado. Acessos às telas também entram na trilha.

## Verificado
Portal: inscrição por **POST real** (ficou **Pendente**, pois a taxa > 0), **"já inscrito"** barra a duplicidade, "minhas inscrições" com cancelar. Gestão: inscritos do evento ("1 de 32 vagas", Carlos, Pendente). Auditoria registrou a inscrição no banco separado, como Carlos. Testes: `InscricaoTest` (pendente/confirmada/lista de espera, duplicidade, prazo encerrado, cancelar próprio, recusa cancelar de outro e recancelar) — suíte total **65 testes**, PHPStan limpo, smoke OK.

## Próximos incrementos (Fase 2)
1. **Inscrição de convidado por token** (página pública por token, sem conta; LGPD — doc 10 §4).
2. **Pagamento online** da taxa (gateway — **decisão de provedor pendente**; sandbox primeiro, nunca chaves reais no seed). Ao confirmar o pagamento, a inscrição **pendente** vira **confirmada**.
