# Módulo Quadras (Fase 3)

As quadras do clube e o horário de cada uma. A equipe cadastra; as [reservas](reservas.md) usam.

## Telas e permissões
| Tela | Permissão |
|---|---|
| `/gestao/quadras` (lista, busca e páginas) | `quadras.ver` |
| `/gestao/quadras/nova`, `/gestao/quadras/{id}` (cadastrar e alterar) | `quadras.editar` |
| excluir | `quadras.excluir` |

Ao nascer, só o administrador tem essas permissões. As quadras reais e os horários **ainda não foram informados pelo clube**: as três de demonstração são fictícias.

## O que se cadastra
| Campo | Regra |
|---|---|
| Nome | obrigatório, sem repetir; a comparação ignora acentos e maiúsculas |
| Descrição | opcional, até 150 letras. O associado lê ao escolher: "Saibro, com iluminação" |
| Abre às / Fecha às | hora cheia ou meia hora; fecha depois de abrir. Aceita "7", "7h", "7h30", "07:30". Meia-noite é "24h" |
| Cada reserva | 30 minutos, 1 hora, 1 hora e meia ou 2 horas |
| Recebendo reservas | desmarcado, ninguém faz reserva nova (reforma, por exemplo); as feitas continuam |

Os horários começam na abertura e seguem de duração em duração; o último termina até fechar. Das 7h às 22h, com 1 hora e meia: 7h, 8h30, 10h... 19h. É `Quadra::horarios()`.

Mudar o horário ou a duração não mexe nas reservas já feitas. O banco continua impedindo que duas ocupem o mesmo tempo ([ADR 0023](../adr/0023-reservas-sem-dupla-ocupacao.md)).

**Excluir** preserva o registro, libera o nome e, com o módulo Reservas ligado, cancela as reservas que a quadra ainda tinha. Cada uma entra na auditoria com o motivo. O sistema ainda não avisa as pessoas.

## O que os outros módulos podem usar
`QuadraRepository` (`porId`, `todas`), `HoraDoDia` e os eventos `QuadraCadastrada`, `QuadraAlterada` e `QuadraExcluida`.

## Testes
`QuadrasTest`: cadastro, busca sem acento, alteração, exclusão, horários gerados, seis horários recusados com o motivo e as formas de escrever a hora.
