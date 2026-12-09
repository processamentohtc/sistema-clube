# ADR 0015 — Auditoria com registro afetado, antes e depois

- **Data:** 2026-12-08
- **Status:** **aceito** pelo clube em 08/12/2026, com guarda de **5 anos**. **Implementado** na etapa E5.4, no mesmo dia. Complementa o ADR 0003. Contexto em [alinhamento visual](../alinhamento-visual.md).

## Contexto
A especificação (doc 15) sempre pediu o **alvo**, o que mudou (**de → para**), o histórico de um registro, filtro por período e exportação. Nada disso existia: a trilha guardava a frase e o nome do evento. A especificação visual enviada pelo clube depende desses dados. Sem eles, seria uma tela bonita e vazia.

## Decisão
1. Um evento de domínio informa, além da frase, um `Fato`:
   - **registro afetado** (tipo, id e nome), para ligação e histórico;
   - **mudanças**: campo em português, valor antes e valor depois. Só os campos que mudaram;
   - **ação** em português ("Alterou", "Excluiu", "Inscreveu");
   - se é **sensível**: exclusões, cancelamentos, dinheiro a devolver, acesso negado, troca de senha, exportação de dados pessoais.

   `DomainEvent` **exige** o `Fato`. Opcional, ele seria esquecido. Todos os eventos existentes foram convertidos.
2. **Justificativa** exigida em poucas ações: excluir associado, excluir ou cancelar evento.
3. **Menos ruído:** abrir uma lista comum deixa de ser registrado. Continuam: toda escrita, acesso a dado pessoal, acesso negado, entrada e saída.
4. **Dados pessoais na trilha:**
   - CPF sempre mascarado (`***.982.247-**`);
   - senha, código e credencial **nunca** entram, nem antes nem depois;
   - o antes e depois guarda dados pessoais antigos, então a trilha tem **prazo de guarda: 5 anos**. O clube costuma guardar por 1 ano e aceitou 5. Fica na configuração, para mudar sem programar.
5. **Encadeamento:** cada registro guarda o hash do anterior. Uma alteração feita direto no banco passa a ser **detectável** por um comando de conferência. Só então a tela pode dizer "trilha verificada", com a data da última conferência.

   O encadeamento detecta adulteração; não a impede, e quem controla o servidor poderia refazer a corrente inteira. Para isso, o último hash deve ser guardado também fora dele (E7).
6. Exportar planilha e PDF, com as fórmulas neutralizadas (ADR 0006). A exportação também é auditada.

7. **A frase de cada acesso é declarada na rota, pelo módulo dono dela.** Feito na E8 (ADR 0018).

## Como ficou
- **Gravações simultâneas:** cada gravação começa reservando a linha única de `trilha_estado`. Quem chegar junto espera. Testado com quatro processos ao mesmo tempo, nos três bancos.
- **Guarda × encadeamento:** `auditoria:descartar` apaga só o começo da corrente e guarda em `trilha_descartes` o resumo do último apagado, de onde a conferência recomeça. Recusa-se a apagar se a trilha não estiver íntegra: seria destruir a prova.
- **Registros já existentes** entraram na corrente na atualização, sem antes e depois. Com isso, registro sem número é sempre falso, e a conferência denuncia.
- **De quem era a ficha:** a rota com `{id}` diz o tipo do registro, e o acesso entra no histórico dele. O nome é o último que a trilha conhece; se ela ainda não viu nenhum, aparece o número.
- **Menos ruído:** um envio que virou fato não gera também um registro de acesso. Salvar sem mudar nada não vira "alterou".
- **PDF** pelo próprio navegador, em uma página feita para impressão. Dispensa uma biblioteca a mais para manter e atualizar.

## O que a corrente não resolve
Quem controla o servidor inteiro pode refazê-la, ou fingir um descarte do começo. A defesa é guardar **fora dele** a linha que `auditoria:conferir` mostra. Com `AUDITORIA_ENVIAR_PARA` preenchido, ela vai toda semana por e-mail. A tela diz só "sem sinal de adulteração" e a data da conferência.

## Consequências
Os casos de uso de edição passam a comparar o estado anterior com o novo. A trilha deixa de responder só "quem mexeu" e passa a responder "o que mudou", que é a pergunta de quem investiga.
