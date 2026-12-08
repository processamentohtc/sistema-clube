# ADR 0016 — Identidade do clube e design system

- **Data:** 2026-12-08
- **Status:** aceito e em uso. Pedido do clube: "estabilidade na identidade visual do framework". Complementa os ADRs 0010 e 0014. Guia de uso: [design system](../design-system.md).

## Contexto
No cadastro de associado, os campos do titular tinham cantos arredondados e os dos dependentes, não. A causa era geral: as telas ainda não convertidas tinham 213 estilos escritos à mão. Uma trava impedia que aumentassem, mas não que os campos fossem diferentes entre si. Como o código é escrito principalmente por IA, em sessões diferentes, um padrão que depende de lembrar não se sustenta.

O clube enviou o logotipo e indicou o site, que já tem uma identidade definida: saibro, creme, castanho e títulos com serifa.

## Decisão
1. **Design system próprio e pequeno** sobre o Bootstrap: um bloco de valores, componentes, uma página viva (`/design-system`, só em desenvolvimento) e um guia.
2. **Todas as telas convertidas de uma vez**, sem esperar as etapas E5.2 a E5.4, que passam a tratar do desenho de cada fluxo.
3. **O padrão é conferido por teste**, não por disciplina: no código e medindo cada tela no navegador.
4. **Identidade do site do clube**, com as cores ajustadas onde o contraste pedia.
5. A política de conteúdo do navegador passa a recusar qualquer estilo ou script fora dos arquivos do sistema.

## Diferenças em relação ao site
| Site | Sistema | Por quê |
|---|---|---|
| Fontes Playfair Display e Geist | fontes do aparelho; serifada nos títulos | nada a baixar, e acompanha a letra ampliada (ADR 0014). Dá para adotar a Playfair depois, guardada no sistema |
| Letra de 12 a 14 px em campos e botões | 16 px ou mais | leitura por pessoas idosas, e o iPhone não dá zoom sozinho |
| Cantos de 6, 8, 12 e 16 px | só 12 e 16 px | menos variação para manter |
| Borda de campo quase invisível (`#e6e0d4`) | `#8a7f72` | a WCAG pede contraste 3 |

## Alternativas
| Opção | Por que não |
|---|---|
| Corrigir só o formulário | o problema voltaria na próxima tela |
| Adotar um design system pronto (Material, Carbon) | traz a identidade de outra empresa e mais peso que o necessário |
| Comparar imagens das telas a cada mudança | qualquer texto novo reprova; medir os componentes dá o mesmo resultado com menos alarme falso. Pode ser acrescentado |

## Consequências
Mudar uma cor ou um canto é editar uma linha. Em troca, uma aparência nova exige criar o componente antes de usá-lo.
