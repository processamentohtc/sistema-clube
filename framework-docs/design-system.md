# Design system

O padrão visual do sistema. Vale para toda tela, atual e futura. Motivos no [ADR 0016](adr/0016-identidade-e-design-system.md); regras de celular no [ADR 0014](adr/0014-celular-primeiro.md).

**Ver tudo funcionando:** `composer serve` e abra `/design-system`. A página mostra todos os componentes e só existe em desenvolvimento.

## Três regras
1. **A tela só monta componentes.** Não tem `style=`, `<script>`, `<input>`, `<select>` nem `<textarea>`.
2. **Cor, canto e medida nascem no bloco VALORES** de `public/assets/clube.css`. No resto do arquivo, só `var(--clube-...)`.
3. **Faltou algo? Crie o componente**, mostre-o em `/design-system` e use-o. Nunca resolva em uma tela só.

Cada regra tem um teste que reprova o que sair dela ([travas](#travas)).

## Identidade do Harmonia
Cores e estilo vêm do [site do clube](https://www.harmoniatenisclube.com.br/) e do logotipo.

| Valor | Cor | Uso | Contraste no branco |
|---|---|---|---|
| `--clube-primaria` | saibro `#b55233` | botão principal | 5,0 |
| `--clube-primaria-escura` | `#9c4329` | links, item atual do menu, contorno do foco | 6,5 |
| `--clube-primaria-clara` | `#f8ebe5` | fundo do item atual | — |
| `--clube-tinta` | `#1f2937` | texto | 14,7 |
| `--clube-suave` | `#4b5563` | texto de apoio | 7,6 |
| `--clube-fundo` | creme `#faf7f2` | fundo da página | — |
| `--clube-borda-campo` | `#8a7f72` | borda dos campos (mínimo 3) | 3,9 |
| `--clube-perigo` | vermelho `#b00020` | excluir, erro | 7,3 |

O saibro e o vermelho são próximos. Por isso excluir é sempre **contorno** na tela, com a palavra escrita, e só fica cheio na janela de confirmação. Cor nunca é o único sinal.

**Logotipo:** `public/assets/identidade/`. `logo.webp` é o arquivo enviado pelo clube. Os ícones são a bola com o "H", recortada do brasão, como no ícone do site. Nunca redesenhar, recolorir ou esticar. Usar sobre branco ou creme. O logotipo e o nome são do clube e **não** fazem parte da licença MIT do código.

> O arquivo do logotipo tem 320 px de largura e fica um pouco suave em telas muito nítidas. Com uma versão em vetor (SVG, PDF ou AI), basta trocar o arquivo.

**Tela de Início:** `manifesto.json` tem o nome, o nome curto ("Harmonia") e os ícones usados quando a pessoa adiciona o sistema ao celular.

**Letra:** a do próprio aparelho. Títulos usam a serifada do aparelho, no espírito do site (no iPhone, New York). Nada é baixado.

## Medidas

| Valor | Medida | Uso |
|---|---|---|
| `--clube-raio` | 12 px | campo, botão, aviso, grupo, item de menu |
| `--clube-raio-cartao` | 16 px | cartão e janela |
| `--clube-alvo` | 48 px | altura de campos e botões |
| `--clube-alvo-minimo` | 44 px | qualquer outra coisa que se toca |

São só **dois cantos**. Um teste impede o terceiro. (Os cantos acompanham o tamanho da letra; os valores acima são para letra de 16 px.)

## Componentes
Nas telas: `{% import "componentes/tela.html.twig" as t %}` e `{% import "componentes/formulario.html.twig" as f %}`.

| Preciso de | Uso |
|---|---|
| Título da tela | listas e telas principais: `tela` no `include` do topo. Detalhe e formulário: `<h1>` no conteúdo, com o logotipo no topo. Só um por página |
| Bloco branco | `class="cartao"` |
| Texto, e-mail, senha, data, número | `f.campo(nome, rótulo, valores, erros, atributos, dica)` |
| Lista de opções | `f.selecao(nome, rótulo, opções, valores, erros, vazio, dica)`; opções são `{valor, rotulo}` |
| Texto em várias linhas | `f.texto_longo(...)` |
| Caixa de marcar | `f.marcar(nome, texto, marcado, atributos)` |
| Escolher vários de uma lista | `f.marcar_varios(nome, título, opções, marcados, erros)`; no controller, `$l->marcados(...)` |
| Vários campos com o mesmo nome | `f.campo_repetido(nome, número, rótulo, valor, atributos)` |
| Acrescentar linhas de campos | `<fieldset class="grupo" data-repetir="Acrescentar dependente">` com várias `linha-de-campos` |
| Campos lado a lado | `<div class="linha-de-campos">`; no celular ficam um embaixo do outro |
| Campos que formam um conjunto | `<fieldset class="grupo">` com `<legend>` |
| Ação principal | `btn btn-primary`, um por tela |
| Outras ações | `btn btn-outline-primary` |
| Excluir, cancelar | `btn btn-outline-danger` |
| Botão da largura da tela no celular | acrescente `acao-principal` |
| Vários botões juntos | `<div class="acoes">` |
| Mensagem | `t.aviso('erro' \| 'certo' \| 'atencao' \| 'info', texto)` |
| Perguntar antes de agir | `<form data-confirmar="Excluir {{ nome }}?" data-confirmar-acao="Excluir">` |
| Lista de registros | `<table class="lista">` com `data-rotulo` em cada `<td>` e `class="principal"` no título. Vira cartões no celular |
| Procurar em uma lista | `f.busca(endereço, termo, rótulo, manter)`; `manter` leva junto o que já está no endereço, como `{quadra: 1}` |
| Ir às outras páginas da lista | `t.paginas(pagina, endereço, {busca: termo})` |
| Escolher o que a lista mostra | `t.filtros(endereço, nome, opções, atual, outros)`; opções são `{valor, rotulo, quantos}`. Serve também para escolher o dia |
| Horários para tocar e escolher | `<ul class="horarios">` com um `<li><a class="btn btn-outline-primary" aria-label="Quadra 1, às 8h">8h</a></li>` por horário |
| Dizer que deu certo | no controller, `Recados::deixar(texto)`; o layout mostra |
| Cartão que leva a outra tela | `t.cartao_link(endereço, título, texto, situação, tipo)` |
| Situação em poucas palavras | `t.situacao('certo' \| 'atencao' \| 'info' \| 'neutro' \| 'erro', texto)`. O texto diz tudo; a cor só reforça |
| Valor em dinheiro | `t.valor(dinheiro)`, que escreve "Gratuito" em vez de "R$ 0,00" |
| Enviar um link | `t.compartilhar(rótulo, título, endereço, principal)` |
| Dados de um registro | `<dl class="dados">` |
| Telefone e e-mail que se tocam | `t.telefone(valor)`, `t.email(valor)` |
| Itens separados por linha | `class="item"` |
| Texto menos importante | `class="suave"` |
| Voltar | `t.voltar(endereço, texto)` |
| Histórico do registro, só para quem vê a auditoria | `t.historico(tipo, id)` |
| Pedir o motivo antes de algo grave | tela comum `justificar.html.twig`; com `perigoso: false` e `rotulo`, para o que não desfaz nada |
| Imprimir ou salvar em PDF | botão com `data-imprimir hidden`; `.nao-imprimir` no que não vai para o papel |
| Ícone | `t.icone('nome')`, sempre com texto ao lado. Nomes em `public/assets/vendor/versoes.json` |
| Logotipo | `t.marca(app_nome)` |

Todo `type="password"` ganha o olho sozinho. Espaços usam as classes do Bootstrap (`mb-3`, `mt-4`).

## Criar ou mudar um componente
1. Macro em `resources/views/componentes/` ou classe em `clube.css`, só com `var(--clube-...)`. A regra do celular fica solta; a do computador, dentro de `@media (min-width: ...)`.
2. Exemplo em `src/Modules/DesignSystem/telas/index.html.twig`.
3. Linha na tabela acima.
4. `composer verificar`, push e fotos: `gh run download -n telas`.

**Mudar a identidade:** só o bloco VALORES e a pasta `identidade/`. Confira o contraste: 4,5 para texto, 3 para borda de campo.

**Acessibilidade de um componente novo:** navegue até ele com Tab, acione com Enter e espaço, e leia [o que é garantido](acessibilidade-e-lgpd.md#acessibilidade). Nunca apague o contorno do foco.

## Travas

| O que impede | Onde |
|---|---|
| Estilo ou script escrito na tela | `TelasTest` e a política de conteúdo do navegador, que os recusa |
| Campo ou botão fora dos componentes | `TelasTest` |
| Cor ou canto fora do bloco VALORES; um terceiro canto | `TelasTest` |
| Barreira de acessibilidade, contraste baixo, foco invisível ou escondido, texto cortado | `tests/celular/acessibilidade.spec.js`, em cada tela |
| Campo diferente do vizinho; canto errado em campo, botão, aviso, grupo ou cartão | `tests/celular`, medido no navegador em cada tela |
