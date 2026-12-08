# ADR 0011 — Independência de máquina e travas para código feito por IA

- **Data:** 2026-12-08
- **Status:** aceito; implementação na fase E1 do [planejamento](../planejamento.md)

## Contexto
O projeto precisa continuar de qualquer computador e conta, e será escrito principalmente por IA. Cada sessão começa sem lembrar das anteriores: só conta o que está no repositório.

## Decisão
1. **O GitHub é a única fonte de verdade.** Decisão, estado e próximo passo ficam em `CLAUDE.md`, no planejamento e nos ADRs. Memória local de ferramenta é conveniência, nunca a única cópia.
2. **Clone limpo funciona.** `composer install` e `composer preparar` bastam. Nenhum caminho absoluto; endereços, fuso e credenciais vêm do ambiente.
3. **Integração contínua** repete isso a cada push, em uma máquina neutra.
4. **Regra importante vira teste.** Os testes de arquitetura explicam, na mensagem de falha, o que fazer e qual ADR ler.
5. **Um exemplo a copiar:** o módulo mais recente e completo é a referência indicada nas convenções.
6. Cada fase termina com commit e push nos dois repositórios.

## O que não vai para o GitHub
Segredos (`.env`), bancos locais e logs. Cada máquina cria os seus; o seed recria os dados de demonstração. Dados reais nunca são usados em desenvolvimento.

## Alternativa adiada
Ambiente em contêiner. Ajuda quando o PostgreSQL for necessário no dia a dia, mas exige instalar mais uma ferramenta. Reavaliar na E3.
