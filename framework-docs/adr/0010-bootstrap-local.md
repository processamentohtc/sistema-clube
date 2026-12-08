# ADR 0010 — Bootstrap 5 servido localmente

- **Data:** 2026-12-08
- **Status:** aceito; em uso desde a E5.1. As telas antigas são convertidas até a E5.5 ([planejamento](../planejamento.md)). O [ADR 0014](0014-celular-primeiro.md) define como as telas são desenhadas

## Contexto
As telas repetem estilo à mão. O pedido é usar Bootstrap 5 sem depender só de CDN.

## Alternativas
| Opção | A favor | Contra |
|---|---|---|
| Só CDN | nada a guardar | sem internet, a tela quebra; informa a terceiros quem acessa |
| CDN com reserva local | funciona sem internet | dois caminhos para testar; espera a falha da CDN; mantém terceiros na política de segurança |
| **Só local, minificado** | funciona na rede interna; um caminho; nada sai para terceiros; permite CSP restrita | nós atualizamos |

A vantagem histórica da CDN, aproveitar o arquivo já baixado em outro site, acabou: os navegadores atuais separam o cache por site.

## Decisão
1. CSS e JS **minificados no repositório**, em `public/assets/vendor/bootstrap/<versão>/`, com licença, origem e hash registrados. Linha 5.3, versão fixa. **Sem CDN e sem Node** para rodar ou publicar.
2. O mesmo vale para ícones e fontes.
3. Tema do clube em um arquivo próprio, com as variáveis CSS do Bootstrap. O original nunca é editado.
4. Telas usam **componentes Twig** (`resources/views/componentes/`): campo, botão, tabela, aviso, confirmação. Acessibilidade (rótulo, erro associado, alvo de 44 px) fica resolvida no componente.
5. JavaScript próprio em arquivo, nunca embutido. Tudo que é essencial funciona sem ele.
6. Tema claro único no início, com contraste medido. O escuro entra quando for testado.

## Trava
`TelasTest` proíbe script embutido (`<script>` sem arquivo, `onclick=`, `onsubmit=`) e confere o hash dos arquivos de terceiros. O `style=` das telas antigas está em uma lista com a quantidade de cada uma, que só pode diminuir. `RegrasDeCodigoTest` proíbe endereços externos.

A política de conteúdo só aceita script de arquivo do próprio sistema. Imagens aceitam `data:` por causa dos desenhos que o Bootstrap traz dentro do CSS, como a seta das listas de opções.

## Atualizar o Bootstrap ou acrescentar um ícone
1. Baixe o pacote do registro npm, na origem indicada em `public/assets/vendor/versoes.json`.
2. Bootstrap: nova pasta com a versão, só `bootstrap.min.css`, `bootstrap.bundle.min.js` e `LICENSE`; apague a antiga. Ícone: copie o desenho para um `<symbol>` em `icones.svg`, com nome em português.
3. Atualize `versoes.json` (versão, ícones e `sha384-` em base64) e, se a versão mudou, as constantes de `Recursos`.
4. Rode `composer verificar` e olhe as fotos das telas na verificação do GitHub.

## Consequências
Aparência consistente e troca futura concentrada nos componentes. O Bootstrap tem um visual conhecido; a identidade refinada do clube depende do tema, não das classes padrão.
