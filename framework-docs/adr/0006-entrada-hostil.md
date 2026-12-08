# ADR 0006 — Toda entrada é hostil

- **Data:** 2026-12-08
- **Status:** aceito; implementação na fase E2 do [planejamento](../planejamento.md)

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

1. **Forma (borda)** — `Kernel\Entrada` é o único lugar que toca a requisição. Métodos tipados (`texto`, `inteiro`, `data`, `opcao`, `lista`...) exigem tipo e tamanho máximo, normalizam (UTF-8 válido, forma NFC, sem caracteres de controle, sem espaços nas pontas) e acumulam **erros por campo**. **Senhas nunca são normalizadas nem cortadas.** Campos não declarados são ignorados.
2. **Regra reutilizável** — contrato `Regra`, para o que se repete entre telas. Uma biblioteca pode ser adotada por trás dele.
3. **Significado (domínio)** — objetos de valor (`Cpf`, `Email`, `Dinheiro`) recusam valor inválido, venha de onde vier.
4. **Saída, conforme o destino** — HTML: escape automático do Twig, `|raw` proibido. SQL: sempre parâmetros; nomes de coluna só de lista fixa. Planilha/CSV: neutralizar fórmulas (`=`, `+`, `-`, `@`). Cabeçalho, endereço e nome de arquivo: nunca montados com texto livre.

Vale para **toda** origem externa: formulário, URL, cabeçalho, cookie, JSON, arquivo enviado, aviso de provedor, resposta de API e dados do sistema legado. Arquivos: tipo conferido pelo conteúdo, nome gerado pelo sistema, guardados fora de `public/`.

## Trava
Teste de arquitetura proíbe `getParsedBody`, `getQueryParams`, `getUploadedFiles` e superglobais fora das classes autorizadas, e `|raw` nas telas. Uma bateria de entradas maliciosas percorre todas as rotas de escrita.

## Consequências
Todos os controllers mudam uma vez. Em troca, formulários novos ganham proteção e mensagens por campo sem esforço.
