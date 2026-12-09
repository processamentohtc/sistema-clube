# Acessibilidade e LGPD

Dois requisitos transversais do sistema (especificação, docs 14 e 15 §7). Esta página reúne o que já está implementado e onde mexer.

## Acessibilidade
Meta: **WCAG 2.1 AA**, para um público com muita gente idosa. O GitHub confere isto em **todas as telas**, em dois iPhones, um Android e um computador, a cada envio.

> **Ninguém com deficiência usou o sistema ainda, e nenhum leitor de tela de verdade foi ligado nele.** Testes automáticos acham o que sabem procurar. Falta o que está em [O que só uma pessoa confere](#o-que-só-uma-pessoa-confere).

### O que é garantido, e como se sabe
| A pessoa | O sistema | Teste |
|---|---|---|
| **não usa mouse** | Tab passa por tudo, na ordem da tela, sem prender; o contorno aparece sempre, e nada recebe o foco escondido atrás de uma barra | `andarComTeclado`, em cada tela |
| não usa mouse | a primeira parada é "Pular para o conteúdo"; menu e perguntas abrem com Enter ou espaço, fecham com Esc e devolvem o foco | `acessibilidade.spec.js` |
| **enxerga pouco** | contraste de 4,5 no texto e 3 nas bordas; letra no dobro do tamanho e texto espaçado não cortam nada nem rolam para o lado | `barreiras`, `medirBordas`, `medirEspacado`, `medirLetraDobrada` |
| não distingue cores | toda situação tem palavra e ícone; a cor só reforça | regra do [design system](design-system.md) |
| **não enxerga** | nomes, papéis, regiões e títulos em ordem; tabelas continuam tabelas no celular | `barreiras` (axe-core) |
| não enxerga | "Associado cadastrado." é **dito**, e não só mostrado; envio recusado leva ao motivo, e o nome da página começa com "Erro:" | `acessibilidade.spec.js` |
| **treme ou erra o toque** | alvos de 44 px ou mais; pergunta antes do que não se desfaz | `medir` |
| **lê ou escreve devagar** | a sessão dura duas horas sem uso; cinco minutos antes, a tela pergunta se quer continuar, e nada do que foi escrito se perde | `SessaoTest` e `acessibilidade.spec.js` |
| se incomoda com movimento | respeita "reduzir movimento" do aparelho | `clube.css` |

### Ao criar uma tela
Usando só os componentes, quase tudo vem pronto. O que depende de você:
- O título da página diz onde a pessoa está, do particular para o geral: `Torneio de Verão · Eventos · ...`.
- Um `<h1>` só, e nenhum nível de título pulado.
- Botões iguais em uma lista precisam de nomes diferentes: `aria-label="Inscrever {{ a.nome }}"`, começando pela palavra visível.
- Link que abre outra aba diz isso no texto.
- Campo obrigatório termina com ` *` no rótulo; a pessoa lê "(obrigatório)".
- Algo mudou na tela sem recarregar? Use a função `dizer` de `clube.js`.
- Um link com `role="button"` só quando precisar funcionar sem JavaScript.
- Ponha a tela em `telas.json`: os testes a percorrem sozinhos.

### O que só uma pessoa confere
Quinze minutos por aparelho. Marque aqui quando for feito, com a data.
- [ ] **iPhone com VoiceOver** (Ajustes → Acessibilidade): entrar, abrir um evento, inscrever-se, pagar e ouvir a confirmação, de olhos fechados.
- [ ] **Computador com NVDA** (gratuito, nvaccess.org) e Firefox ou Chrome: cadastrar um associado com um CPF errado, ouvir o erro, corrigir e salvar.
- [ ] **Uma pessoa idosa do clube**, sem ajuda, com o próprio celular. Anote onde ela para, não o que ela diz.

## LGPD (mínimo do MVP)

### Consentimento no cadastro
- Checkbox **obrigatório** no formulário de novo associado, com link à Política de Privacidade.
- Validação no servidor: `CadastrarAssociado` recusa o cadastro sem consentimento (não depende do `required` do HTML).
- Guardado em `associados.consentimento_em`. É **preservado na edição** (não se re-consente ao editar) e exibido na ficha e no portal.

### Política de Privacidade (pública)
- Página `/privacidade` (módulo `Site`, rota pública) explica em linguagem simples: quais dados, para quê, base legal, retenção, direitos e segurança.

### Direito de acesso / portabilidade (exportação)
- **Associado (portal)**: baixa os próprios dados em JSON em `/portal/meus-dados.json` (escopo por dono) — botão "Baixar meus dados" no painel.
- **Administração**: exporta os dados de um associado em `/associados/{id}/exportar` (JSON, permissão `associados.ver`).
- Ambas as exportações são **auditadas** automaticamente (banco separado).

### Exclusão
- A exclusão de associado é **lógica** (ver [módulo Associados](modulos/associados.md)): preserva o histórico mínimo e a trilha de auditoria, como a Política descreve. Uma purga/anonimização definitiva (direito ao esquecimento) será uma operação deliberada à parte.

### Proteção da própria trilha
- A cópia que o associado baixa traz o cadastro, as inscrições, a situação das mensalidades e o acesso ao portal. Módulo novo que guarde dados de alguém acrescenta a parte dele em `DadosPessoais`.
- A auditoria contém dados pessoais; por isso a consulta é restrita à permissão sensível `auditoria.ver`, o CPF aparece mascarado e os registros são descartados depois de **5 anos** (ver [Auditoria](modulos/auditoria.md)). O histórico do associado mostra **quem abriu a ficha dele**.

## Próximos passos
Consentimento também no autocadastro do portal (quando existir), anonimização para o direito ao esquecimento e prazo de guarda dos cadastros (o da auditoria já existe).
