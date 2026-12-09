# Módulo Reservas (Fase 3)

O associado reserva um horário de quadra pelo portal. A equipe vê a agenda do dia, reserva por quem ligou, bloqueia horários para aula, torneio ou manutenção, cancela com motivo e ajusta as regras. Usa as [quadras](quadras.md) e os associados, só pelo `Domain` deles.

## O associado (portal)
Uma decisão por tela:

1. **Reservas** (`/portal/reservas`, na barra inferior): as próximas reservas e o botão "Reservar quadra". Embaixo, as regras em uma frase.
2. **Reservar quadra** (`/portal/reservas/horarios?dia=`): os dias que já podem ser reservados e, para cada quadra que recebe reservas, os horários **livres** que ainda não passaram nem cruzam com uma reserva da própria pessoa, como botões.
3. **Confirmar reserva** (`/portal/reservas/nova?quadra=&inicio=`): quadra, dia, horário e até quando dá para cancelar.
4. **Minha reserva** (`/portal/reservas/{id}`): a situação e, dentro do prazo, "Cancelar reserva".

A próxima reserva também aparece no início do portal. Reserva de outra pessoa responde 404, como se não existisse.

## A equipe
| Tela | Permissão | O que faz |
|---|---|---|
| `/gestao/reservas?dia=` | `reservas.ver` | a agenda do dia: cada quadra com as reservas (nome), os bloqueios (motivo) e os horários livres |
| `/gestao/reservas/nova?quadra=&inicio=` | `reservas.editar` | procura o associado e reserva para ele, com as mesmas regras do portal |
| `/gestao/reservas/{id}` | `reservas.ver` | a reserva; cancelar pede o motivo |
| `/gestao/reservas/bloquear` | `reservas.editar` | tira um intervalo das reservas. Não passa por cima de ninguém: diz quais reservas cancelar antes |
| `/gestao/reservas/regras` | `reservas.regras` | as regras abaixo |

A Secretaria tem `reservas.ver` e `reservas.editar` de início. As regras, só o administrador, até o clube decidir.

## Regras
| Regra | Valor inicial | Ajuste |
|---|---|---|
| Dias de antecedência | 7 (hoje e os 7 dias seguintes) | 1 a 60 |
| Reservas ao mesmo tempo, por associado | 2 | 1 a 20 |
| Cancelar pelo portal até | 2 horas antes | 0 a 72 |

Também valem sempre: só horários da grade da quadra; nada no passado; a quadra precisa estar recebendo reservas; ninguém fica em duas quadras na mesma hora. **Os valores iniciais são suposições**, à espera do clube.

Mudar as regras vale para as próximas reservas. As já feitas continuam.

## Ninguém reserva o que já está reservado
Cada meia hora ocupada vira uma linha em `reservas_ocupacao`, cuja chave é a quadra e a meia hora. O banco recusa a segunda, mesmo com dois cliques no mesmo instante e mesmo depois de a quadra mudar de horário ([ADR 0023](../adr/0023-reservas-sem-dupla-ocupacao.md)). Quem perdeu a disputa lê: "Este horário acabou de ser reservado por outra pessoa. Escolha outro, por favor."

Bloqueios usam o mesmo caminho: são reservas sem associado e com motivo.

## Auditoria
- "Reservou Quadra 1, 10/12/2026, das 8h às 9h." (pelo associado) ou "... para Carlos Andrade." (pela equipe)
- "Cancelou a própria reserva de ..." e "Cancelou a reserva de Carlos Andrade, de ..." com o motivo, marcada como algo que merece atenção
- "Bloqueou Quadra 1, 10/12/2026, das 10h às 12h: Torneio interno." e "Liberou o horário bloqueado de ..."
- "Alterou as regras das reservas de quadra.", com o antes e o depois

A agenda e a ficha mostram nomes: a abertura delas é registrada como consulta de dados pessoais. As reservas entram na cópia dos dados do associado (`/portal/meus-dados.json`).

## Peças
- `Domain`: `Reserva`, `RegrasDeReserva`, `ReservaRepository`, `RegrasDeReservaRepository`, `HorarioOcupado`, `QuandoEOnde` e os fatos `ReservaFeita`, `ReservaCancelada`, `HorarioBloqueado`, `RegrasDeReservaAlteradas`.
- `Application`: `ReservarHorario`, `CancelarReserva` (dono), `CancelarPelaEquipe`, `BloquearHorario`, `SalvarRegras`, `CancelarReservasDaQuadra` (quando a quadra é excluída) e `HoraDoClube`.
- `Presentation`: `AgendaDeQuadras` (monta o dia), `HorarioPedido` (lê `quadra` e `inicio`), `ReservasDoAssociado` (início do portal e cópia dos dados) e os dois controllers.
- Tabelas: `reservas`, `reservas_ocupacao` e `reservas_regras` (uma linha).

## Testes
`ReservasTest`, com o relógio parado: escolher, confirmar e cancelar; cada regra; o prazo de cancelamento; o banco recusando a sobreposição; a equipe reservando, bloqueando e cancelando; as regras pela tela; quem não pode; a exclusão da quadra; a cópia dos dados. No navegador (`fluxos.spec.js`): o associado reserva e cancela no iPhone, e a secretaria bloqueia e libera no iPhone pequeno.

## Ainda não existe
- **Avisar** quem teve a reserva cancelada pela equipe ou pela exclusão da quadra: depende das Notificações. A tela lembra a equipe de avisar.
- Regras por categoria de associado, convidados na reserva, lista de espera de horário e reservas repetidas (toda terça às 8h).
- Restringir quem está com a mensalidade em atraso ou suspenso: decisão do clube.
