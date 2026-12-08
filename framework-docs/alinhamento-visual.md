# Alinhamento visual: referências do clube × projeto

> **Estado: direção visual APROVADA pelo clube** em 08/12/2026, com um acréscimo: botão de mostrar a senha em todos os campos de senha ([ADR 0014](adr/0014-celular-primeiro.md)). A E5.1 está liberada. Seguem em aberto as [decisões](#decisões-que-dependem-do-clube) sobre identidade visual, prazo de guarda da auditoria (necessária para a E5.4), mensagens e quem testa no iPhone.

O clube enviou três arquivos: uma especificação de auditoria para ERP, o protótipo em HTML dela e uma lista de 14 referências (4 de auditoria, 10 de chat e e-mail). Pediu telas **pensadas primeiro para o celular, com atenção ao iPhone**. Este documento diz o que aproveitar, o que adaptar e o que muda no plano.

![Esboço de três telas no celular](prototipos/telas-celular.jpg)

Esboço aberto em [prototipos/telas-celular.html](prototipos/telas-celular.html). As cores são provisórias.

## O que foi visto
- Especificação e protótipo: lidos por inteiro. O protótipo foi aberto e usado em tamanho de iPhone.
- Auditoria: as 4 referências foram vistas. As duas do Figma também em tamanho de iPhone.
- Chat e e-mail: os 10 itens da lista são imagens no Dribbble e foram vistos (o da caixa de e-mails "Kastamer", só em parte). Duas linhas da lista estavam coladas uma na outra; foram separadas.
- "Mensagens internas Adianti Framework": citado sem endereço. Entendido como uma caixa de entrada com assunto, entre usuários do sistema.

## O achado principal
**As referências foram desenhadas para computador.** No celular (390 × 844):

| O que foi medido | Protótipo enviado | Nossas telas hoje |
|---|---|---|
| Na lista de auditoria, sem rolar para o lado, vê-se | só data e nome. **O que aconteceu fica fora da tela**: a tabela tem 1117 px | a frase inteira |
| Onde começa a lista | a 1063 px, depois de uma tela inteira de indicadores | depois dos filtros, quase no fim da primeira tela |
| Texto menor que 14 px | 141 de 153 textos | só nos dados técnicos da auditoria |
| Alvos de toque menores que 44 px | 20 de 29 | **a maioria** |
| Campos menores que 16 px, em que o iPhone dá zoom sozinho | 3 de 3 | os 6 de dependentes, no cadastro de associado |
| Cinza dos rótulos (mínimo 4,5) | 2,56, reprovado | 6,40 |
| Detalhe do evento | a gaveta passa da borda: o botão de fechar fica cortado | não existe |

As duas referências do Figma têm o mesmo problema da tabela. Ou seja: aproveitamos as **ideias** das referências, não o desenho.

**As nossas telas também não estão prontas para o celular.** Quatro estouram a largura (lista, ficha e cadastro de associados; lista de eventos), e o menu ocupa três linhas.

## Auditoria: ideia por ideia
| Ideia da especificação | Decisão proposta | Motivo |
|---|---|---|
| Antes e depois de cada campo | **adotar** | já é requisito nosso (doc 15 §2) e ainda não existe. No celular, um valor embaixo do outro, com as palavras "Antes" e "Depois": cor sozinha não basta |
| Etiqueta com ícone e cor por tipo de ação | **adotar**, em português | "Alterou", "Excluiu"; nunca `UPDATE`, `DELETE` |
| Registro afetado, com ligação para ele | **adotar** | é o "alvo" do doc 15. A coluna existe e está **vazia em todos os registros** |
| Histórico de um registro, dentro da ficha dele | **adotar** | doc 15 §6. Só para quem pode ver auditoria |
| Resumo em linguagem humana | **já temos** | continua sendo o centro da tela |
| Busca, período e filtro por módulo | **adotar** | no celular: busca, dois períodos e um botão "Filtrar" |
| Destaque para o que é sensível | **adotar**, com dois níveis | "sensível" e "comum". Três níveis de criticidade exigem uma classificação que ninguém manteria |
| Separar pessoa de integração | **adotar** | o sistema já sabe quando o acesso foi por token; falta gravar isso na trilha |
| Lista densa + gaveta lateral | **adaptar** | no celular, o detalhe é uma **página com endereço próprio**: o gesto de voltar do iPhone funciona e dá para enviar o link. No computador, lista e detalhe lado a lado |
| Exportar | **adaptar** | planilha e PDF, para a diretoria (doc 15 §6). JSON só para a TI. Exportar também é auditado |
| Indicadores no topo | **reduzir** | no celular empurram a lista para fora da tela. No máximo o número de ações sensíveis, e só no computador os demais |
| Justificativa obrigatória | **adotar em poucas ações** | excluir associado, excluir ou cancelar evento. Exige um campo novo nessas telas |
| Selo "Log Imutável SHA-256" | **não mostrar agora** | nossa trilha não permite alterar pela aplicação, mas **não tem encadeamento por hash**. Não anunciamos o que não existe. O encadeamento é bom e fica proposto no ADR 0015 |
| "Último backup", "Retenção: 5 anos" | **não mostrar agora** | não há rotina de backup nem prazo definido. Entram quando existirem (E7) |
| Filial, SKU, NF-e, alçadas | **descartar** | são de ERP; o clube não tem |
| Tailwind e fontes por CDN | **descartar** | contraria o ADR 0010: Bootstrap 5 local, sem terceiros |
| Código do protótipo (HTML montado por JavaScript) | **descartar** | insere dados na página sem proteção, o que contraria o ADR 0006. Vale como desenho, não como código |
| Fonte Inter + JetBrains Mono | **usar a fonte do aparelho** | no iPhone é a San Francisco: familiar, nítida, sem baixar nada, e acompanha o tamanho de letra da pessoa |
| Tema escuro (uma das referências) | **depois** | um tema bem feito primeiro (ADR 0010) |

## Chat e e-mail
Não existe esse módulo no projeto, e ele **não faz parte da E5**. As referências mostram caminhos diferentes: atendimento ao cliente, conversa de equipe e caixa de e-mail. Quase todas têm 3 ou 4 colunas, só de computador; apenas uma mostra o celular, com o padrão certo: **lista → conversa → voltar**.

**Recomendação:** um módulo **Mensagens** entre associado e secretaria, por assunto, na Fase 3, junto com Notificações.
- Aproveitar: lista com nome, assunto, trecho e hora; balões com lados diferentes; "marcar como resolvido"; campo de escrever fixo embaixo.
- Não aproveitar: escrita por IA (mandaria dados de associados a terceiros), presença on-line, áudio e vídeo.
- Sem promessa de resposta imediata: um chat ao vivo exige alguém de plantão.

Assim que o clube confirmar quem conversa com quem, entra no plano do produto.

## O que muda no plano
1. **ADR 0014 (novo, aceito):** celular primeiro, iPhone como referência de teste.
2. **ADR 0015 (novo, proposto):** auditoria com registro afetado, antes e depois, relevância e justificativa.
3. **Fase E5 dividida em etapas**, começando pelo que o associado usa no celular ([planejamento](planejamento.md)).
4. **Módulo Mensagens** registrado como candidato à Fase 3.

## Problemas nossos que a comparação revelou
- **94% da trilha é ruído:** de 606 registros no banco de desenvolvimento, 571 são simples aberturas de tela. O doc 15 §5 já dizia para não registrar leitura de listas comuns.
- **CPF completo na frase** de cadastro, alteração e exclusão de associado. O doc 15 §7 pede para não expor sem necessidade. Proposta: `***.982.247-**`.
- **Nome técnico na tela:** a operação aparece como `InscricaoRealizada`, `PagamentoADevolver`.
- **Sem paginação nem período:** a tela mostra só os 200 últimos registros.

## Decisões que dependem do clube
1. **Identidade visual:** há logotipo e cores oficiais? Sem isso, sigo com azul e neutros, trocáveis em um único arquivo.
2. **Auditoria (ADR 0015):** aprovar o antes e depois. Ele guarda dados pessoais antigos na trilha, então precisa de um **prazo de guarda**. Sugestão: 5 anos, a confirmar com o jurídico.
3. **Mensagens:** entre quem? Sugestão: associado e secretaria, na Fase 3.
4. **Teste em iPhone real:** quem do clube pode testar? O navegador usado aqui simula o tamanho, **não o Safari**.
