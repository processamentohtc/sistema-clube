# Tarefas automáticas

O que o sistema faz sozinho. A fila e as rotinas são do núcleo (`src/Kernel/Tarefas`); este módulo mostra ao administrador o que parou. Decisões no [ADR 0020](../adr/0020-tarefas-automaticas.md).

## No servidor: um agendamento
A cada minuto. Nada mais precisa ser agendado.

```
* * * * * cd /caminho/do/sistema && php bin/console tarefas:rodar >/dev/null 2>&1
```
No Windows, uma tarefa no Agendador que rode `php bin/console tarefas:rodar` na pasta do sistema, repetida a cada minuto.

## Rotinas
| Nome | De quanto em quanto tempo | O que faz |
|---|---|---|
| `auditoria.conferir` | 1 dia | confere se a trilha foi adulterada |
| `auditoria.descartar` | 30 dias | apaga os registros que passaram de 5 anos |
| `backup.fazer` | 1 dia | faz e confere o backup, se `BACKUP_CHAVE` e `BACKUP_PASTA` existem |
| `ambiente.conferir` | 1 dia | em produção, confere se o servidor continua bem configurado |
| `auditoria.enviar_resumo` | 7 dias | manda para fora do servidor o código que resume a trilha |
| `mensalidades.atualizar` | 1 hora | atualiza as cópias, se houver fonte configurada |

Cada uma roda logo na primeira vez que o agendamento funciona.

## Criar uma tarefa no seu módulo
1. Uma classe que implementa `Tarefa`, em `Application/`. Modelo: `AtualizarMensalidades`.
2. No `register()` do módulo: `$container->get(RegistroDeTarefas::class)->registrar('quadras.avisar', AvisarReserva::class);`. Para rodar de tempos em tempos, acrescente `cadaMinutos: 60`.
3. Para pôr na fila, injete `Fila` no caso de uso e chame dentro da `Transacao` que grava o fato: `$this->fila->acrescentar('quadras.avisar', ['reserva' => $id], chave: (string) $id)`.

Regras:
- **Repetir não pode duplicar nada.** A tarefa pode rodar duas vezes.
- Guarde **ids**, não cópias. Ao rodar, leia de novo: algo pode ter mudado.
- Outro sistema não respondeu? Lance qualquer exceção: a fila tenta mais tarde. Só uma pessoa resolve? Lance `NaoAdiantaRepetir`, com a mensagem para ela.
- A mensagem de erro aparece na tela: sem nome, CPF nem segredo.

## Telas
`/gestao/tarefas`, permissão `tarefas.resolver`, de início só do administrador. Mostra o que parou, com **Tentar de novo** e **Descartar** (com motivo). As duas ficam na auditoria. O aviso no topo das telas aparece só para quem pode resolver.

## Testes
`FilaTest`, `TrabalhadorTest` e `TarefasTest`.
