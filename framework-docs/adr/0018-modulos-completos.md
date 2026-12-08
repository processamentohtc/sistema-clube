# ADR 0018 — Módulos completos em si mesmos

- **Data:** 2026-12-08
- **Status:** aceito e em uso. Pedido do clube: fechar o máximo da fundação no início, porque virão muitos módulos ainda não previstos. Uso em [criar um módulo](../criar-um-modulo.md).

## Contexto
Desligar um módulo já não afetava os outros, mas **criar** um obrigava a mexer em arquivos comuns: permissões no `Seeder`, ligações em `config/container.php`, frases da auditoria em uma lista do núcleo, numeração única de migrations, telas em uma pasta geral e exemplos em um teste só. Com muitos módulos, feitos em sessões diferentes, isso vira conflito e esquecimento.

## Decisão
1. **Uma pasta, um módulo.** Classe `<Nome>Module`, quatro camadas, `migrations/` e `telas/`. A classe estende `Modulo` e declara ligações, permissões, comandos e dados de demonstração. Os testes dele ficam em `tests/Modules/<Nome>`.
2. **Instalado é diferente de ligado.**

   | | Instalado: a pasta existe | Ligado: está em `config/modulos.php` |
   |---|---|---|
   | Vale | tabelas, permissões, contratos do domínio, modelos de tela | rotas, menu, avisos, reações a eventos |

   Por isso desligar não quebra ninguém: Inscrições continua lendo eventos com o módulo Eventos desligado.
3. **A rota diz como aparece na auditoria.** Sem frase, o teste reprova.
4. **Permissão é declarada pelo módulo e criada uma vez** por `db:migrate`, também em produção. Depois, quem concede é o clube: atualizar o sistema nunca devolve o que foi tirado. Sem papéis, só o administrador.
5. **Migrations de módulo levam data e hora no nome.** A ordem é a de criação. As quatro antigas ficam em `database/migrations`.
6. **Dados de demonstração recusam produção.** Trazem senhas conhecidas. A primeira conta de uma instalação nasce com `php bin/console conta:administrador`, que pergunta a senha. O que o clube precisa de verdade (categorias, setores) vai em migration.
7. **Gerador próprio** (`modulo:criar`). O que ele cria passa em todas as verificações sem retoque. Um teste gera um módulo fictício, usa pela tela e o apaga.
8. **Busca e páginas no padrão.** `TextoDeBusca` guarda o texto sem acento em uma coluna, porque cada banco compara de um jeito. `Pagina` e os componentes `f.busca` e `t.paginas` cuidam do resto.

## Alternativas
| Opção | Por que não |
|---|---|
| Cada módulo como pacote do Composer | versões e publicação para administrar, sem ganho com um sistema só |
| Ligar sozinho tudo o que estiver na pasta | um módulo pela metade apareceria para as pessoas. Ligar é decisão explícita |
| Contratos só dos módulos ligados | desligar Eventos derrubaria Inscrições |
| Gerador com perguntas sobre cada campo | vira outra linguagem para aprender. O esqueleto com um campo é fácil de completar |

## Travas
`ModulosTest`: estrutura da pasta, nome das permissões, frase em toda rota, nome das migrations e nenhuma citação a módulos em `config/`, `public/` e `bin/`. `CamadasTest` e `RotasTest` continuam valendo para todos.

## Consequências
A cada requisição, o sistema lê a lista de pastas e cria um objeto leve por módulo instalado. Com dezenas de módulos, é irrelevante; se um dia pesar, guarda-se a lista pronta.

`config/autenticacao.php` ainda cita a classe do meio de senha, porque escolher os meios de entrar é configuração da instalação.
