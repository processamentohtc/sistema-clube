# ADR 0023 — Reservas sem dupla ocupação, com regras que o clube ajusta

- **Data:** 2026-12-09
- **Status:** aceito e implementado (Fase 3)

## Contexto
Quadra é disputada: no domingo de manhã, várias pessoas tentam o mesmo horário quase ao mesmo tempo. Uma reserva dupla é o defeito mais visível que um sistema de clube pode ter. O sistema roda em três bancos (ADR 0007) e a equipe pode mudar o horário e a duração das quadras a qualquer momento.

O clube ainda não disse quais são as regras: antecedência, quantas reservas por pessoa, até quando cancelar.

## Decisão
1. **O banco garante.** Cada meia hora ocupada é uma linha em `reservas_ocupacao`, com chave (quadra, meia hora). Duas reservas não ocupam o mesmo tempo, nem em corrida, nem com durações diferentes. Cancelar apaga as linhas da reserva. Por isso toda duração é múltipla de meia hora.
2. **Bloqueio é reserva** sem associado e com motivo. Passa pela mesma garantia.
3. **As regras do associado são dados**, editáveis em `/gestao/reservas/regras`, com valores iniciais prudentes. Valem para as próximas reservas.
4. **Equipe e associado seguem as mesmas regras.** A equipe só tem a mais: cancelar fora do prazo, com motivo.
5. **Na barra do portal**, Reservas entra no lugar de Inscrições, que passa para dentro de Eventos. Continuam 4 destinos (ADR 0014).

## Alternativas
| Opção | Por que não |
|---|---|
| Conferir antes de gravar | dois pedidos ao mesmo tempo passam os dois na conferência |
| Valor único em (quadra, início) | não pega reservas que começam em horas diferentes e se cruzam, como depois de mudar a duração |
| Trancar a tabela | cada banco tranca de um jeito; mais lento e fácil de esquecer |
| Regras no código ou no `.env` | o clube dependeria de um programador para mudar um número |

## O preço
- Uma linha por meia hora: uma reserva de 2 horas são 4 linhas. Um clube não sente.
- O limite de reservas por pessoa é conferido antes de gravar: dois cliques em horários diferentes no mesmo instante podem passar uma vez do limite. Não tira horário de ninguém.
- Mudar a grade não move as reservas feitas: elas aparecem na agenda como foram marcadas.

## Travas
`ReservasTest::testOBancoNaoAceitaDoisNoMesmoHorario` tenta sobrepor uma reserva com início diferente e confere que nada sobra da tentativa; a bateria roda nos três bancos.
