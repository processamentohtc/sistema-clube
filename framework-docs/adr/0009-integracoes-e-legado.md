# ADR 0009 — Integrações e sistema legado (Delphi 7)

- **Data:** 2026-12-08
- **Status:** arquitetura aceita; **transporte em aberto** (ver perguntas no [planejamento](../planejamento.md#perguntas-em-aberto)). Implementação na fase E6.

## Contexto
O sistema vai conviver com um legado em Delphi 7. Limitações típicas dessa geração, **a confirmar**: texto em Windows-1252 em vez de UTF-8, nenhum suporte nativo a JSON e dificuldade com HTTPS moderno. Deixar o formato dele entrar no nosso domínio espalharia essas limitações pelo sistema inteiro.

## Decisão
1. **Porta no domínio, adaptador na infraestrutura** para toda integração, como já é em Pagamentos (ADR 0004). O domínio pergunta "qual a situação deste associado?", nunca "qual o campo `ST_SOC`?".
2. **Módulo `Legado`** como camada de tradução: códigos, textos, datas e valores são convertidos ali. Desligá-lo não afeta os demais.
3. **Um dono por informação.** Para cada dado, um sistema manda e o outro guarda cópia. Sem dono definido, o dado não sincroniza.
4. **Tabela de vínculos** (sistema, tipo, identificador externo, identificador nosso). Chaves do legado não viram nossas chaves.
5. **Troca por filas**: saída gravada na mesma transação do fato; entrada com identificação única, para repetir sem duplicar; falhas repetidas vão para uma lista que uma pessoa resolve. O legado fora do ar não derruba nada.
6. Dado do legado também é **entrada hostil** (ADR 0006).
7. **Adaptador simulado** desde o início, com exemplos reais anonimizados, para desenvolver em qualquer máquina sem o legado.
8. Começar **só leitura** (legado → sistema novo). Escrita no legado depende de decisão própria.

## Transportes avaliados
| Opção | A favor | Contra | Exige |
|---|---|---|---|
| O Delphi chama nossa API | direto, com as regras do nosso lado | JSON e HTTPS moderno em Delphi 7 podem precisar de componente externo | código-fonte e quem compile |
| Ler o banco do legado | não altera o legado | acopla ao esquema dele; exige rede e acesso restrito | banco conhecido, usuário só leitura |
| Escrever no banco do legado | imediato | **ignora as regras do programa e pode corromper dados** | evitar |
| Troca de arquivos | simples e tolerante a falhas | atraso; controle de arquivos | pasta comum e rotina de exportação |
| **Programa-ponte** ao lado do legado, que lê e envia por HTTPS | não altera o Delphi; só conexão de saída; isola rede e formato | mais uma peça para instalar e acompanhar | um computador sempre ligado na rede do clube |

**Inclinação atual:** programa-ponte com leitura restrita do banco. Funciona sem o código-fonte e com o sistema novo hospedado fora. Só se confirma com as respostas.

## Trava
O adaptador real e o simulado passam pela mesma bateria de contrato. Teste de arquitetura impede que outros módulos usem classes do `Legado`.
