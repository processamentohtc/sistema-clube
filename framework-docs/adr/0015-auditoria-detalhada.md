# ADR 0015 — Auditoria com registro afetado, antes e depois

- **Data:** 2026-12-08
- **Status:** **aceito** pelo clube em 08/12/2026, com guarda de **5 anos**. Implementação na etapa E5.4. Complementa o ADR 0003. Contexto em [alinhamento visual](../alinhamento-visual.md).

## Contexto
A especificação (doc 15) sempre pediu o **alvo**, o que mudou (**de → para**), o histórico de um registro, filtro por período e exportação. Nada disso existe: a trilha guarda a frase e o nome do evento. A especificação visual enviada pelo clube depende desses dados. Sem eles, seria uma tela bonita e vazia.

## Decisão
1. Um evento de domínio **pode** informar, além da frase:
   - **registro afetado** (tipo, id e nome), para ligação e histórico;
   - **mudanças**: campo em português, valor antes e valor depois. Só os campos que mudaram;
   - **ação** em português ("Alterou", "Excluiu", "Inscreveu");
   - se é **sensível**: exclusões, cancelamentos, dinheiro a devolver, acesso negado, troca de senha, exportação de dados pessoais.

   Os 18 eventos atuais continuam válidos e ganham esses dados aos poucos.
2. **Justificativa** exigida em poucas ações: excluir associado, excluir ou cancelar evento.
3. **Menos ruído:** abrir uma lista comum deixa de ser registrado. Continuam: toda escrita, acesso a dado pessoal, acesso negado, entrada e saída.
4. **Dados pessoais na trilha:**
   - CPF sempre mascarado (`***.982.247-**`);
   - senha, código e credencial **nunca** entram, nem antes nem depois;
   - o antes e depois guarda dados pessoais antigos, então a trilha tem **prazo de guarda: 5 anos**. O clube costuma guardar por 1 ano e aceitou 5. Fica na configuração, para mudar sem programar.
5. **Encadeamento:** cada registro guarda o hash do anterior. Uma alteração feita direto no banco passa a ser **detectável** por um comando de conferência. Só então a tela pode dizer "trilha verificada", com a data da última conferência.

   O encadeamento detecta adulteração; não a impede, e quem controla o servidor poderia refazer a corrente inteira. Para isso, o último hash deve ser guardado também fora dele (E7).
6. Exportar planilha e PDF, com as fórmulas neutralizadas (ADR 0006). A exportação também é auditada.

7. **A frase de cada acesso é declarada na rota, pelo módulo dono dela.** Hoje estão em uma lista única no núcleo (`AuditStore`), que cresceria a cada módulo novo.

## A resolver na implementação
- **Encadeamento com gravações simultâneas:** dois registros ao mesmo tempo não podem apontar para o mesmo anterior. Testar nos três bancos.
- **Prazo de guarda × encadeamento:** apagar os antigos quebra a corrente. É preciso fechar períodos com um hash final antes de descartá-los.
- **Registros já existentes:** ficam como estão, sem antes e depois, e a tela precisa mostrá-los bem.

## Consequências
Os casos de uso de edição passam a comparar o estado anterior com o novo. A trilha deixa de responder só "quem mexeu" e passa a responder "o que mudou", que é a pergunta de quem investiga.
