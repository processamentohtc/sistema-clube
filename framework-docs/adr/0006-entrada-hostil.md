# ADR 0006 — Toda entrada é hostil

- **Data:** 2026-12-08
- **Status:** aceito e implementado (fase E2 do [planejamento](../planejamento.md))

## Contexto
Os controllers leem a requisição direto e convertem com `(string)`. Um campo enviado como lista provoca avisos internos, o e-mail não é validado e não há limite de tamanho. A proteção depende de cada tela lembrar.

## Alternativas
| Opção | A favor | Contra |
|---|---|---|
| Filtro global que "limpa" tudo (`strip_tags`, `htmlspecialchars` na entrada) | simples; age em tudo | corrompe dados legítimos e senhas; escapa duas vezes; o perigo depende do destino, que a entrada não conhece |
| Biblioteca de validação usada em cada controller | pronta e madura | valida, mas não obriga o uso; o valor continua sem tipo |
| **Leitor único tipado + objetos de valor** | um só caminho; o valor sai tipado; dá para proibir os outros caminhos por teste | pequeno código próprio a manter |

## Decisão
Quatro barreiras, cada uma com uma responsabilidade:

1. **Forma (borda)** — `Kernel\Entrada` é o único lugar que toca a requisição. Os campos só podem ser lidos dentro de `Entrada::ler(...)`, que lança `EntradaInvalida` se algo não passar: não há como obter um valor e esquecer de conferi-lo. Os métodos (`texto`, `textoOpcional`, `inteiroOpcional`, `opcao`, `marcado`, `linhas`...) exigem tipo e tamanho máximo, normalizam (UTF-8 válido, forma NFC, sem caracteres invisíveis, sem espaços nas pontas) e acumulam **erros por campo**. **Senhas (`segredo`) nunca são normalizadas nem cortadas.** Campos não declarados são ignorados.
2. **Regra reutilizável** — contrato `Regra`. O adaptador `Aceito` reaproveita a regra de um objeto de valor e mostra a mensagem dele no campo certo. Uma biblioteca pode ser adotada por trás do mesmo contrato.
3. **Significado (domínio)** — objetos de valor (`Cpf`, `Email`, `Dinheiro`) recusam valor inválido, venha de onde vier.
4. **Saída, conforme o destino** — HTML: escape automático do Twig, `|raw` proibido. SQL: sempre parâmetros; nomes de coluna só de lista fixa. Planilha/CSV: neutralizar fórmulas (`=`, `+`, `-`, `@`). Cabeçalho, endereço e nome de arquivo: nunca montados com texto livre.

Vale para **toda** origem externa: formulário, URL, cabeçalho, cookie, JSON, arquivo enviado, aviso de provedor, resposta de API e dados do sistema legado. Arquivos: tipo conferido pelo conteúdo, nome gerado pelo sistema, guardados fora de `public/`.

## Trava
`RegrasDeCodigoTest` proíbe `getParsedBody`, `getQueryParams`, `getUploadedFiles` e superglobais fora de quatro classes autorizadas, e `|raw` nas telas. `EntradasHostisTest` ataca cada campo de cada rota de escrita; **rota nova sem exemplo em `EXEMPLOS` faz o teste falhar**.

## Consequências
Todos os controllers mudam uma vez. Em troca, formulários novos ganham proteção e mensagens por campo sem esforço.
