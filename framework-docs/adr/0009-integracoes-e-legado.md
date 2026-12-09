# ADR 0009 — Integrações e sistema legado (Delphi 7)

- **Data:** 2026-12-08
- **Status:** arquitetura aceita; **integração adiada por decisão do clube**. A base está pronta, com um simulador (fase E6). Falta só a conexão real: o transporte é escolhido quando a integração for contratada ([roteiro](../ligar-o-legado.md)).

## Contexto
O sistema vai conviver com um legado em Delphi 7, com banco **Firebird**, que é o sistema que controla as **mensalidades**. Limitações típicas dessa geração, **a confirmar**: texto em Windows-1252 em vez de UTF-8, nenhum suporte nativo a JSON e dificuldade com HTTPS moderno. Deixar o formato dele entrar no nosso domínio espalharia essas limitações pelo sistema inteiro.

## Decisão
1. **Porta no domínio, adaptador na infraestrutura** para toda integração, como já é em Pagamentos (ADR 0004). O domínio pergunta "qual a situação deste associado?", nunca "qual o campo `ST_SOC`?".
2. **Módulo `Legado`** como camada de tradução: códigos, textos, datas e valores são convertidos ali. Desligá-lo não afeta os demais.
3. **Um dono por informação.** Para cada dado, um sistema manda e o outro guarda cópia. Sem dono definido, o dado não sincroniza.
4. **Tabela de vínculos** (sistema, tipo, identificador externo, identificador nosso). Chaves do legado não viram nossas chaves.
5. **Troca por filas**: saída gravada na mesma transação do fato; entrada com identificação única, para repetir sem duplicar; falhas repetidas vão para uma lista que uma pessoa resolve. O legado fora do ar não derruba nada.
6. Dado do legado também é **entrada hostil** (ADR 0006).
7. **Adaptador simulado** desde o início, com exemplos reais anonimizados, para desenvolver em qualquer máquina sem o legado.
8. Começar **só leitura** (legado → sistema novo). Escrita no legado depende de decisão própria.

## Como ficou (E6)
| Decisão | No código |
|---|---|
| 1. Porta no domínio | `FonteDeMensalidades`, no módulo [Mensalidades](../modulos/mensalidades.md) |
| 2. Camada de tradução | módulo [Legado](../modulos/legado.md). Um teste impede qualquer outro de usá-lo |
| 3. Um dono por informação | a situação é do legado; aqui há uma cópia com a hora, que ninguém edita |
| 4. Vínculos | `Kernel\Integracao\Vinculos` |
| 5. Filas | `Kernel\Tarefas` ([ADR 0020](0020-tarefas-automaticas.md)) |
| 6. Entrada hostil | `LinhaDoLegado`. O que não se entende vira um problema para alguém, nunca um palpite |
| 7. Simulado | `BancoSimulado`, com a mesma bateria de contrato que a conexão real terá de cumprir |
| 8. Só leitura | a porta só tem perguntas |

**Acrescentado na prática:** na dúvida sobre de quem é uma linha, o sistema não mostra nada. CPF que mudou, dois cadastros com o mesmo CPF e código que já é de outra pessoa param e pedem conferência. Mostrar a dívida de outra pessoa seria pior do que não mostrar.

## Transportes avaliados
| Opção | A favor | Contra | Exige |
|---|---|---|---|
| O Delphi chama nossa API | direto, com as regras do nosso lado | JSON e HTTPS moderno em Delphi 7 podem precisar de componente externo | código-fonte e quem compile |
| Ler o banco do legado | não altera o legado | acopla ao esquema dele; exige rede e acesso restrito | banco conhecido, usuário só leitura |
| Escrever no banco do legado | imediato | **ignora as regras do programa e pode corromper dados** | evitar |
| Troca de arquivos | simples e tolerante a falhas | atraso; controle de arquivos | pasta comum e rotina de exportação |
| **Programa-ponte** ao lado do legado, que lê e envia por HTTPS | não altera o Delphi; só conexão de saída; isola rede e formato | mais uma peça para instalar e acompanhar | um computador sempre ligado na rede do clube |

**Inclinação atual:** programa-ponte com leitura restrita do banco. Funciona sem o código-fonte e nos dois cenários de hospedagem (ADR 0013).

## Firebird: o que conferir quando a integração começar
- **Versão do servidor** e do arquivo do banco: definem o programa cliente e a forma de autenticação.
- **Conjunto de caracteres** do banco e de cada coluna (`WIN1252`, `NONE`...). Com `NONE`, a conversão de acentos é responsabilidade do adaptador.
- Usuário **próprio e só de leitura**, de preferência sobre *views* criadas para a integração. Nunca o `SYSDBA`.
- Transações curtas e só de leitura. Transação longa atrapalha a limpeza do Firebird e deixa o legado lento.
- Testar sempre em uma **cópia restaurada** do backup, nunca no banco em uso.
- A extensão `pdo_firebird` é exigida **só** onde o adaptador roda, nunca no sistema principal.

## Primeiro uso previsto
Consultar a **situação das mensalidades** para o portal e para liberar ou restringir serviços (RF14). O dono dessa informação é o legado; o sistema novo guarda uma cópia com a hora da consulta e **nunca** a altera. Sem resposta do legado, vale a última situação conhecida, com a data visível.

**Restringir serviços ainda não está ligado:** o clube precisa definir quais, depois de quanto tempo e com que aviso.

## Trava
O adaptador real e o simulado passam pela mesma bateria de contrato (`ContratoDoBancoTestCase`). Teste de arquitetura impede que outros módulos usem classes do `Legado`.
