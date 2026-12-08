# Módulo Pagamentos (Fase 2)

Pagamento online da **taxa de evento**. Ao ser pago, a inscrição **pendente** vira **confirmada**. Mensalidades continuam fora do escopo. Decisões em [ADR 0004](../adr/0004-pagamento-por-porta-e-adaptador.md).

> **Estado:** funciona de ponta a ponta com o **provedor simulado** (só desenvolvimento). **Ainda não recebe dinheiro de verdade**: falta escolher o provedor e escrever o adaptador.

## Fluxo
1. A pessoa clica em **Pagar** — o associado na própria inscrição, `/portal/inscricoes/{id}`; o convidado no comprovante `/inscricao/{codigo}`.
2. `IniciarPagamento` confere a posse e a situação, abre (ou reaproveita) a cobrança e leva à página do provedor.
3. O provedor chama `POST /pagamentos/aviso`. `ProcessarAviso` confere autenticidade, referência e valor.
4. Aprovado → pagamento **pago** e inscrição **confirmada**, juntos. Não aprovado → a inscrição segue pendente, a pessoa é informada e pode tentar de novo.

## Regras
| Situação | O que acontece |
|---|---|
| Clicar duas vezes em Pagar | mesma cobrança |
| Aviso repetido | sem efeito |
| Aviso sem assinatura válida ou de referência desconhecida | recusado (400), registrado no log |
| Valor diferente do cobrado | não confirma; fica na auditoria |
| Inscrição em lista de espera, cancelada ou já confirmada | não abre cobrança |
| Evento não publicado (cancelado, encerrado) | não abre cobrança |
| Inscrição cancelada com cobrança aberta | a cobrança é cancelada no sistema |
| A equipe confirma quem pagou no balcão | a cobrança online em aberto é cancelada no sistema |
| Dinheiro chega para inscrição cancelada, já paga ou acertada no balcão | registrado como pago + **Avaliar devolução** |
| Provedor fora do ar | mensagem amigável; nova tentativa usa a mesma referência |

`pago` é definitivo: nenhum aviso posterior o desfaz.

## Peças
- **Domain**: `Pagamento`, `SituacaoPagamento`, `PagamentoRepository`, porta `GatewayPagamento` (+ `Cobranca`, `AvisoPagamento`, `AvisoInvalido`, `FalhaNoGateway`) e os eventos auditados `PagamentoIniciado`, `PagamentoConfirmado`, `PagamentoRecusado`, `PagamentoDivergente`, `PagamentoADevolver`.
- **Application**: `IniciarPagamento`, `ProcessarAviso`.
- **Infrastructure**: `SqlPagamentoRepository`, `GatewayFactory`, `GatewaySimulado`, `GatewayIndisponivel`.
- **Presentation**: `PagamentoController`, `PagamentoGestaoController` (`/gestao/eventos/{id}/pagamentos`, permissão `pagamentos.ver`), `PagamentosDoEvento` (o que pede devolução vem primeiro; o total do site, separado do que a equipe confirmou), `PagamentoSimuladoController` (rotas só existem com o provedor simulado) e `ConsultaPagamentos`.
- **Estrutura** em `0001_base.php`: tabela `pagamentos` (a coluna única `em_aberto_de` garante uma só cobrança em aberto) e `inscricoes.codigo`.

## Modularidade
Pagamentos depende de Inscrições; Inscrições não conhece Pagamentos. As telas de outros módulos pedem `servico('pagamentos')`, **nulo** quando o módulo está desligado. Nesse caso as inscrições seguem funcionando e a pessoa é orientada a procurar a secretaria (coberto por teste).

## Configuração
| Variável | Valor |
|---|---|
| `PAGAMENTO_PROVEDOR` | `nenhum` (padrão) ou `simulado` (só `APP_ENV=local/testing`) |
| `PAGAMENTO_SEGREDO` | assina os avisos; nunca versionar. Vazio no simulado = avisos de fora são sempre recusados |

## Verificado
Navegador: convidado não aprovado → avisado → nova tentativa → confirmada; associado paga pelo portal; cobrança aprovada após o cancelamento → "Avaliar devolução" na gestão; associado recebe 403 na gestão e não paga inscrição alheia. `curl`: aviso forjado → 400. Trilha legível no banco separado. Testes: `PagamentoTest` e `ModuloPagamentosTest`.

## Pendências
- Adaptador do provedor real.
- Expirar inscrições pendentes há muito tempo (hoje seguram a vaga).
- Envio do comprovante por e-mail (depende de Notificações): hoje o convidado precisa guardar o endereço da página.
