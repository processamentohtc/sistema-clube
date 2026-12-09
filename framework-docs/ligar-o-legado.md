# Ligar o sistema em Delphi

Roteiro para quando o clube decidir ligar o sistema antigo (Delphi 7 e Firebird), que controla as mensalidades. **Nada disto foi feito ainda**, por decisão do clube. Tudo o que não depende dele está pronto e testado com um simulador ([ADR 0009](adr/0009-integracoes-e-legado.md)).

## O que já existe
```
sistema em Delphi ──?── BancoDoLegado ── TradutorDoLegado ── FonteDeMensalidades ── cópia ── telas
                    ▲   (só o simulado)   (de quem é, o que diz)     (porta)        (banco nosso)
                    └── falta isto
```
A cada hora, uma rotina pergunta por todos os associados e guarda uma cópia. As telas leem só a cópia: se o outro sistema cair, elas mostram a última situação conhecida, com a data.

## 1. Perguntar ao clube
- [ ] Qual a **versão** do servidor Firebird e em que computador ele está? Fica ligado sempre?
- [ ] Há uma **cópia do banco** para testar? Nunca desenvolver no banco em uso.
- [ ] Onde está a informação de mensalidade em atraso? Uma coluna pronta ou uma conta sobre os vencimentos?
- [ ] O que conta como **em atraso**? A partir de quantos dias? Boleto vencido no fim de semana conta?
- [ ] O CPF está preenchido e certo em todos os cadastros? E o de dependentes?
- [ ] O que o associado deve ver, e o que deve ser **restrito** a quem está em atraso?

## 2. Criar a *view* no Firebird
Uma *view* isola o sistema novo das tabelas antigas. Se elas mudarem, só a *view* muda. As colunas são estas; os nomes das tabelas abaixo são **inventados**, para ilustrar:

```sql
CREATE VIEW V_CLUBE_MENSALIDADES (CODIGO, CPF, SITUACAO, ABERTO_DESDE) AS
SELECT s.COD, s.CPF,
       CASE WHEN MIN(b.VENCIMENTO) IS NULL THEN 'D' ELSE 'A' END,
       MIN(b.VENCIMENTO)
  FROM SOCIOS s
  LEFT JOIN BOLETOS b ON b.COD_SOCIO = s.COD AND b.PAGO = 'N' AND b.VENCIMENTO < CURRENT_DATE
 GROUP BY s.COD, s.CPF;
```
Só essas quatro colunas. Nome, valores e boletos não são necessários; o que não vem não vaza.

Crie um usuário próprio, com permissão de leitura **só nessa view**. Nunca o `SYSDBA`.

## 3. Escolher o caminho
Depende de onde o sistema novo estiver ([ADR 0013](adr/0013-hospedagem-flexivel.md)):

| Onde | Caminho |
|---|---|
| No clube, na mesma rede | o sistema lê a *view* direto, com `pdo_firebird`. Mais simples |
| Fora do clube | um **programa-ponte** no clube lê a *view* e envia por HTTPS. O Firebird nunca fica acessível pela internet |

**Na mesma rede**, é uma classe:
1. `src/Modules/Legado/Infrastructure/BancoFirebird.php`, que implementa `BancoDoLegado` (dois métodos). Conexão com tempo limite curto, de uns 5 segundos: o botão "Conferir agora" espera por ela. Transação curta e só de leitura. Data no formato `2026-11-05`. Qualquer falha de conexão vira `FonteForaDoAr`.
2. Um teste que estende `ContratoDoBancoTestCase`, sobre uma cópia do banco com os dois cadastros fictícios que ele descreve.
3. A opção `firebird` em `FabricaDaFonte` e `config/legado.php`, com endereço, usuário e senha **só no ambiente**.

**Com programa-ponte**, é ele quem toma a iniciativa, e faltam duas peças: o programa e uma rota da API que receba as linhas. A rota guarda o que chegou em uma tabela de passagem, e um `BancoDoLegado` lê essa tabela. Se ela estiver velha, lança `FonteForaDoAr`. O resto não muda. Use um token próprio para o programa, só com essa permissão.

## 4. Experimentar antes de mostrar
1. Ligue em um ambiente de ensaio, com cópia dos dois bancos.
2. Rode `php bin/console tarefas:rodar` e abra **Tarefas automáticas**. Cadastros que não batem aparecem ali, pelo código. Espere vários na primeira vez.
3. Corrija no sistema em Delphi ou no cadastro daqui. Nunca na tabela `vinculos`.
4. Compare uma amostra com a secretaria: uns 20 em dia e 20 em atraso.
5. Desligue o Firebird de propósito. As telas devem continuar, com a data da última informação.

## 5. Decidir o que fica redundante
O cadastro de associados tem a situação "Inadimplente", marcada à mão. Com a ligação real, seriam **duas respostas para a mesma pergunta**. Retire essa opção do cadastro e deixe só "Ativo" e "Suspenso", que são decisões do clube.

## Cuidados com dados do Delphi 7
- **Acentos:** a *view* não traz nomes, de propósito. Se um dia trouxer, converta de Windows-1252 para UTF-8 no `BancoFirebird`.
- **`CHAR` vem com espaços no fim**, e CPF guardado como número perde os zeros da frente. `LinhaDoLegado` já trata os dois, e o simulador os imita.
- **Data "vazia" costuma ser 30/12/1899.** É recusada, e o cadastro aparece para conferência. Se for comum, trate na *view* (`NULLIF`).
