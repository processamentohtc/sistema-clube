# ADR 0017 — Mensagens e avisos internos

- **Data:** 2026-12-08
- **Status:** conceito definido pelo clube; implementação na Fase 3 do produto, no módulo de comunicação. As [perguntas](#a-confirmar-com-o-clube) abaixo são respondidas quando ele começar.

## O que o clube definiu
Mensagens **como e-mails internos**, no modelo do Adianti Framework. **Não é chat em tempo real**, pelo menos por enquanto. Três usos:

| Uso | Exemplo dado pelo clube | Frequência |
|---|---|---|
| **Sistema → usuário** | "O funcionário X realizou o pedido de compra nº 1213", mostrado ao responsável do setor | frequente |
| **Entre usuários da empresa** | registro, documentação e acompanhamento de processos internos | frequente |
| **Secretaria ↔ associado** | a conversa do dia a dia continua no WhatsApp | pouca |

## Decisão
Um módulo, com **duas coisas diferentes**, como no Adianti:

| | **Aviso** | **Mensagem** |
|---|---|---|
| Quem envia | o sistema, a partir de um evento | uma pessoa |
| Tem | texto curto e botão que leva ao registro ("Ver pedido 1213") | assunto, texto e respostas no mesmo assunto |
| Pede resposta | não | pode pedir |
| Onde aparece | sino com contador | caixa de entrada, enviadas e arquivadas |

1. **O módulo que gera o fato não conhece o de avisos.** Ele dispara um evento de domínio; o módulo de comunicação escuta e decide quem recebe. Desligá-lo não afeta nada (diretriz de módulos).
2. **O destinatário é uma função, não uma pessoa fixa:** "responsável pelo setor de compras". O sistema descobre quem é na hora do envio. O cadastro de setores já existe; faltam os **responsáveis**.
3. **Mensagem pode estar ligada a um registro** (evento, inscrição, pedido). Na tela dele aparecem as mensagens do assunto: é o que serve ao acompanhamento de processos.
4. **Mensagem enviada não se edita nem se apaga.** Cada pessoa arquiva a sua cópia. Sem isso, não valeria como registro.
5. **Só quem participa lê.** Administrador não lê conversa alheia pela tela. A auditoria registra que houve envio e leitura, nunca o conteúdo.
6. **Associado** só conversa com a secretaria, nunca com outro associado nem com um funcionário específico.
7. **Sem atualização ao vivo:** o contador é atualizado ao abrir cada tela. Se um dia houver chat, ele entra como outro canal, sem mudar o que foi gravado.
8. **Canais de fora** (e-mail, notificação no aparelho, WhatsApp) ficam atrás de uma porta com adaptadores, como nos ADRs 0004 e 0009. O primeiro é e-mail, do qual "esqueci minha senha" também depende.

Nada é copiado do Adianti: aproveitamos o conceito, com código próprio.

## No celular
Lista → mensagem → voltar, cada uma com endereço próprio. Na área da equipe, o item entra no menu. No portal, a barra inferior já tem os 4 destinos que cabem: as mensagens ficam em "Início", com aviso do que há de novo.

## Setores
O clube tem hoje **Secretaria, Portaria, Limpeza, Cozinha, Bar, Manutenção e Quadras**, e precisa poder **criar outros** pela tela. Por isso setor é um cadastro, nunca uma lista fixa no código: o [módulo Setores](../modulos/setores.md), já pronto. Os responsáveis serão definidos depois.

## A confirmar com o clube
1. **Responsáveis** por setor: pode haver mais de um, e um substituto?
2. **Anexos** nas mensagens? Aumentam a utilidade como registro, mas pedem cuidado com arquivos (ADR 0006) e espaço.
3. **Prazo de guarda** das mensagens. Sugestão: os mesmos 5 anos da auditoria.

**Respondido em 08/12/2026:** um módulo de **Compras** é possível, mas fica para depois, como outros que ainda serão pedidos.
