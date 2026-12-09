# Módulo Mensalidades

Mostra se as mensalidades de um associado estão em dia. Quem sabe é o **sistema financeiro do clube**; este módulo só pergunta e guarda uma cópia com a hora. Não há cobrança, valor nem boleto aqui: continuam fora do escopo.

> **Estado:** funciona com um **simulador**, só em desenvolvimento. Sem fonte configurada (`LEGADO_FONTE=nenhuma`, o padrão), nada sobre mensalidades aparece em tela nenhuma. A ligação real segue o [roteiro](../ligar-o-legado.md).

## O que cada um vê
| Quem | Onde | O quê |
|---|---|---|
| Associado | cartão no início do portal e `/portal/mensalidades` | em dia ou em aberto, desde quando e a data da informação |
| Equipe (`mensalidades.ver`) | ficha do associado | o mesmo, e **Conferir agora**, para quem está no balcão dizendo que já pagou |

## Regras
- **As telas leem só a cópia.** Nenhuma espera o outro sistema, exceto o botão "Conferir agora".
- A cópia é atualizada de hora em hora por uma [rotina](tarefas.md). Com a fonte fora do ar, vale a última conhecida. Passadas 24 horas, a tela avisa que não conseguiu atualizar. Na volta, atualiza-se sozinha.
- Resposta antiga nunca desfaz uma mais nova.
- **Mudança** de situação vai para a auditoria e para o histórico do associado. Conferir e achar o mesmo, não.
- Excluir o associado apaga a cópia.
- **Ninguém é restringido por atraso.** Quais serviços, depois de quanto tempo e com que aviso são decisões do clube.

## Peças
- **Domain:** `FonteDeMensalidades` (a porta), `SituacaoConferida` (a cópia), `MensalidadesRepository`, `MensalidadesMudaram`.
- **Application:** `ConferirMensalidades` e a rotina `AtualizarMensalidades`.
- **Presentation:** `ConsultaMensalidades`, que os outros módulos usam por `servico('mensalidades')`.

Quem precisar da situação em uma **regra** (por exemplo, ao reservar uma quadra) usa `MensalidadesRepository::de($associadoId)`. Nulo ou "não encontrado" significa que não sabemos: na dúvida, não restrinja.

## Experimentar
```bash
php bin/console legado:simular em-atraso 529.982.247-25   # Carlos, da demonstração
php bin/console legado:simular fora-do-ar                 # e depois: no-ar
```
Depois, "Conferir agora" na ficha, ou `php bin/console tarefas:rodar`.

## Ainda não existe
A cópia de dados que o associado baixa (LGPD) não inclui a situação das mensalidades nem as inscrições: só o cadastro.
