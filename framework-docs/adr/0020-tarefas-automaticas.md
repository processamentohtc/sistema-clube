# ADR 0020 — Tarefas automáticas: fila no banco e um só agendamento

- **Data:** 2026-12-08
- **Status:** aceito e implementado (fase E6)

## Contexto
Parte do trabalho não cabe no tempo de abrir uma tela: perguntar algo a outro sistema, enviar um e-mail, conferir a auditoria. O outro lado pode estar fora do ar, e a pessoa não pode esperar nem perder o pedido. O sistema será instalado no clube ou fora, por quem talvez não seja especialista ([ADR 0013](0013-hospedagem-flexivel.md)).

## Decisão
1. **A fila é uma tabela do próprio banco** (`tarefas`). Posta na mesma transação do fato, a tarefa só existe se o fato aconteceu.
2. **Um comando, uma vez por minuto:** `php bin/console tarefas:rodar`. Ele faz o que está na fila e chama as **rotinas** na hora de cada uma. Rotina nova não exige mexer no servidor.
3. **Falhou, tenta de novo sozinho**, esperando 1, 2, 4, 8, 16, 32 e 60 minutos. Depois de 8 tentativas, ou quando a tarefa diz que não adianta repetir, ela **para e chama uma pessoa**: aviso no topo das telas do administrador e a tela "Tarefas automáticas".
4. **Pode rodar mais de uma vez.** Se o servidor cai entre terminar e anotar, a tarefa repete. Toda tarefa é escrita para que repetir não duplique nada.
5. **Cada módulo declara as suas** em `register()`. Com o módulo desligado, elas esperam.

## Alternativas descartadas
| Opção | Por que não |
|---|---|
| Redis, RabbitMQ ou outro servidor de filas | mais uma peça para instalar, proteger e acompanhar; perde a garantia da mesma transação |
| Um agendamento no servidor por rotina | cada módulo novo exigiria mexer no servidor, e alguém esqueceria |
| Processo sempre ligado | precisa de quem o vigie e reinicie, diferente em cada sistema operacional |
| Fazer tudo durante o clique | a tela fica refém do outro sistema |

## Garantias, e o teste de cada uma
- Dois processos nunca fazem a mesma tarefa: quatro processos de verdade disputam a fila nos três bancos, e um teste força o pior instante.
- Quem caiu no meio perde a vez depois de 30 minutos, e não consegue concluir depois o que outro assumiu.
- A mesma tarefa não entra duas vezes. Se é pedida enquanto roda, roda outra vez, porque pode não ter visto a última mudança.
- Tarefa que derruba o processo toda vez acaba parando, em vez de repetir para sempre.

## Consequências
- Sem o agendamento, nada automático acontece. Se ele já rodou e parou há mais de uma hora, o administrador é avisado. Se nunca rodou, a tela "Tarefas automáticas" diz; a conferência do ambiente (E7) vai cobrar.
- A espera mínima é de até um minuto. Serve a um clube; não serve a conversa em tempo real.
- O erro de uma tarefa parada aparece na tela. Escreva-o para quem vai resolver, sem nome, CPF nem segredo.
