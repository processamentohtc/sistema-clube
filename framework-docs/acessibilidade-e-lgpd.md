# Acessibilidade e LGPD

Dois requisitos transversais do sistema (especificação, docs 14 e 15 §7). Esta página reúne o que já está implementado e onde mexer.

## Acessibilidade (baseline WCAG 2.1 AA)

No layout base (`resources/views/layout.html.twig`), herdado por todas as telas:
- `lang="pt-BR"`, `charset` e `viewport` corretos, sem bloquear o zoom; letra de 17 px que, no iPhone, acompanha o tamanho escolhido nos Ajustes.
- **Skip-link** "Pular para o conteúdo" (visível ao foco do teclado) que leva ao `<main id="conteudo" tabindex="-1">` (WCAG 2.4.1).
- **Foco sempre visível** via `:focus-visible` em links, botões, campos e `summary` (WCAG 2.4.7).
- **`prefers-reduced-motion`**: reduz animações/transições para quem configurou isso no S.O. (WCAG 2.3.3).
- Rodapé com link para a **Política de Privacidade** em todas as páginas.

Nas telas: rótulos (`<label>`) associados a cada campo, mensagens de erro com `role="alert"`, e `<details>` para "dados técnicos" na auditoria. Todas as telas seguem o [design system](design-system.md), com o contraste das cores calculado. O GitHub confere tamanho de letra, alvos de toque e letra ampliada. A revisão com leitor de tela fica para a E5.5.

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
Consentimento também no autocadastro do portal (quando existir), anonimização para o direito ao esquecimento, prazo de guarda dos cadastros (o da auditoria já existe) e auditoria de QA de acessibilidade tela a tela.
