# ADR 0014 — Celular primeiro, com o iPhone como referência

- **Data:** 2026-12-08
- **Status:** aceito pelo clube em 08/12/2026. Em uso em todas as telas. Complementa o ADR 0010. Contexto em [alinhamento visual](../alinhamento-visual.md).

## Contexto
O clube informou que as telas são usadas principalmente no celular e que boa parte das pessoas tem iPhone. O público inclui pessoas idosas e com baixa visão (especificação, doc 14). Hoje o sistema foi desenhado para computador: quatro telas estouram a largura do celular, e a maioria dos alvos de toque tem menos de 44 px.

## Decisão
**Cada tela é desenhada e aprovada primeiro em 390 px de largura.** A versão de computador acrescenta, nunca o contrário. Precisa funcionar a partir de 320 px, que também cobre a letra ampliada.

### Regras de tela
1. **Nada rola para o lado.** Lista no celular é uma pilha de cartões; a partir de 768 px, o **mesmo componente** vira tabela. Ninguém escreve duas versões.
2. **Um objetivo por tela**, com a ação principal em um botão largo.
3. **Texto a partir de 16 px** (17 px no corpo); 13 px só no rótulo da barra inferior, sempre com ícone. Contraste AA medido.
4. **Alvo de toque de 44 px ou mais**, com 48 px nos botões principais.
5. **Portal:** barra inferior com até 4 destinos (Início, Eventos, Inscrições, Conta). **Área interna:** título e botão "Menu"; no computador, menu lateral.
6. **Detalhe é uma página com endereço próprio**, não uma camada por cima: o gesto de voltar funciona e o link pode ser enviado.
7. Nada depende de passar o mouse, arrastar ou segurar o dedo.
8. Datas e horas por extenso: "quinta, 7 de janeiro, às 9h".
9. **Todo campo de senha tem o botão de mostrar e ocultar** (ícone de olho), por padrão do framework. Ver abaixo.

### Mostrar e ocultar a senha
Pedido do clube. Vale para **todos** os campos de senha, atuais e futuros, sem a tela precisar pedir:
- a senha começa oculta; o botão alterna e diz em que estado está, também para leitores de tela, com o nome do campo ("Mostrar: Nova senha", "Ocultar: Nova senha");
- o alvo de toque tem 44 px ou mais, e tocar nele não fecha o teclado do iPhone;
- ao enviar o formulário, o campo volta a ser de senha antes de sair da tela. Assim o navegador não a guarda como texto comum e o preenchimento automático (Face ID) continua funcionando;
- cada campo tem o próprio botão: mostrar um não mostra os outros;
- sem JavaScript, o botão não aparece e o campo funciona normalmente.

Digitar no celular sem ver o que se escreve é a maior causa de erro de senha, ainda mais para pessoas idosas. O risco, alguém ver a tela, é decidido por quem está com o aparelho na mão.

### Cuidados com o Safari do iPhone
| Comportamento | O que fazemos |
|---|---|
| Campo com letra menor que 16 px faz a página dar zoom sozinha | todo campo tem 16 px ou mais. **Nunca** bloquear o zoom: a pessoa com baixa visão precisa dele |
| Recorte da câmera e barra de gestos cobrem o conteúdo | `viewport-fit=cover` com as margens seguras (`env(safe-area-inset-*)`) |
| A barra do navegador aparece e some, e `100vh` erra a altura | `100dvh`, com alternativa para versões antigas |
| O teclado cobre o que está fixo embaixo | a barra inferior não aparece em formulários; o botão de enviar rola com a página |
| Teclado e preenchimento automático | `inputmode`, `autocomplete` e `type` corretos: CPF numérico, e-mail sem maiúscula, senha guardada com Face ID |
| Seletor de data | usamos o do próprio aparelho |
| Instalação | "Adicionar à Tela de Início": ícone e manifesto. O iPhone não oferece sozinho; mostramos como fazer |
| Notificações | no iPhone, só para quem adicionou à Tela de Início (iOS 16.4 ou mais novo). Por isso e-mail continua necessário |

No iPhone, Chrome e outros navegadores usam, na prática, o mesmo motor do Safari: testar no Safari cobre quase todos.

**Versões:** iOS 16 ou mais novo com a experiência completa. Em versões anteriores, tudo que é essencial continua funcionando.

### Fonte
A do próprio aparelho. No iPhone é a San Francisco e, nos títulos, a New York. Não baixa nada e respeita a letra ampliada.

## Alternativas descartadas
| Opção | Por quê |
|---|---|
| Aplicativo na App Store | custo, aprovação da Apple e um segundo sistema para manter. A API permite no futuro |
| Versão separada para celular | duas telas para cada mudança |
| Adaptar depois as telas de computador | é a situação atual |

## Trava
- `tests/celular` abre as telas em navegadores de verdade, com o tamanho de um iPhone, de um iPhone pequeno (320 px), de um Android e de um computador. Os dois iPhones usam o WebKit, o motor do Safari. Falha se a página rolar para o lado (também com a letra no dobro do tamanho), se um alvo tiver menos de 44 px, se um texto ou campo tiver menos de 16 px ou se faltar o olho em um campo de senha.
- Roda na verificação do GitHub. Node e navegadores de teste **não** são necessários para rodar ou publicar o sistema.
- **Teste em um iPhone de verdade: adiado.** O clube não tem um disponível (08/12/2026). Até lá, vale o tamanho de iPhone no motor do Safari, e isso basta para concluir as etapas. O que ele não alcança está na [lista para quando houver um aparelho](../planejamento.md#quando-houver-um-iphone).

## Consequências
Telas internas com muita informação (inscritos, auditoria) terão menos itens por tela no celular. A secretaria, que usa computador, ganha a versão em tabela.
