# ADR 0004 — Pagamento online por porta e adaptador

- **Data:** 2026-12-08
- **Status:** aceito (provedor real ainda não escolhido)

## Contexto
A taxa de evento precisa ser paga online por associados e convidados (especificação, docs 10 §4 e 17 §3). O clube ainda não contratou um provedor. As regras (quando cobrar, quando confirmar, o que fazer com avisos repetidos) não dependem dele.

## Decisão
1. O domínio conhece só a porta **`GatewayPagamento`** (`abrirCobranca`, `lerAviso`). Cada provedor é um adaptador na Infrastructure, escolhido em `config/pagamentos.php` pela `GatewayFactory`.
2. **Só o aviso autenticado do provedor confirma um pagamento.** A volta da pessoa ao site não confirma nada.
3. O processamento é **idempotente** (a condição do `UPDATE` decide) e pagamento + inscrição mudam na **mesma transação** (`Kernel\Database\Transacao`). Eventos de domínio saem depois do commit.
4. **Uma cobrança em aberto por inscrição**, garantida pela coluna única `em_aberto_de`.
5. **Nenhum dado de cartão ou conta** passa pelo sistema: a pessoa paga na página do provedor.
6. Para desenvolver sem provedor há o **`GatewaySimulado`**, que percorre o mesmo caminho (página + aviso assinado por HMAC). Ele é **recusado fora de `APP_ENV=local/testing`**: nesse caso o pagamento online fica desligado e o erro vai para o log.

## Consequências
- O padrão é `PAGAMENTO_PROVEDOR=nenhum`: sem configuração, as telas orientam a procurar a secretaria.
- Dinheiro recebido sem inscrição a confirmar (cancelada ou já paga) é registrado e sinalizado como **"Avaliar devolução"**. O sistema não devolve dinheiro: isso é feito por pessoas, no provedor.
- Aviso com valor diferente do cobrado não confirma nada e fica na auditoria.

## Como ligar um provedor real
1. Escrever `GatewayXyz implements GatewayPagamento`. `abrirCobranca` deve usar a `referencia` como chave de idempotência, e `lerAviso` deve conferir a autenticidade conforme a documentação do provedor (se o aviso só trouxer um id, consultar a API dele).
2. `$caminhoRetorno` é relativo: o adaptador precisa completar com o endereço público do sistema.
3. Incluir o caso na `GatewayFactory`. Credenciais **somente** em variáveis de ambiente, começando pelas de *sandbox*.
4. Cadastrar `POST /pagamentos/aviso` como endereço de avisos no provedor.
5. Incluir o site do provedor em `destinos_de_formulario` (`config/seguranca.php`). Sem isso, o navegador bloqueia a ida do botão “Pagar” para a página dele.
6. Atualizar a Política de Privacidade com o compartilhamento de dados com o provedor.
