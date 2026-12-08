# ADR 0005 — CSRF por verificação de origem

- **Data:** 2026-12-08
- **Status:** aceito

## Contexto
Sem proteção, outro site poderia enviar um formulário ao sistema em nome de quem está logado. A especificação exige a defesa (docs 10 §2 e 11, RNF01). O meio tradicional é um código secreto em cada formulário, que depende de o programador lembrar e expira com a página aberta — ruim para um público leigo.

## Decisão
1. O middleware **`VerificarOrigem`** barra (403) toda requisição de escrita que não tenha partido do próprio site. Usa `Sec-Fetch-Site`; na falta dele, `Origin` ou `Referer` comparados ao `Host`. **Sem nenhuma indicação, nega.**
2. Vale para todas as rotas. Nenhum formulário precisa fazer nada.
3. Exceções: leituras (`GET`, `HEAD`, `OPTIONS`), chamadas com token **Bearer** e rotas declaradas com **`'origem_externa' => true`**, reservadas a máquinas que se autenticam por outro meio (hoje, só `POST /pagamentos/aviso`).
4. Fica **depois** da auditoria de acesso, como toda barreira: a tentativa barrada entra na trilha.
5. Segunda barreira: cookie de sessão `SameSite=Lax`, `HttpOnly` e `Secure` sob HTTPS, com modo estrito. A sessão **só é criada no login**. Se fosse criada em qualquer visita, um envio vindo de outro site (que chega sem o cookie) receberia uma sessão nova e derrubaria o login da pessoa.

## Consequências
- **Nunca altere dados em uma rota `GET`**: ela não é verificada. A única exceção é `/sair`, cujo pior caso é a pessoa precisar entrar de novo.
- Um proxy reverso precisa repassar o `Host` original.
- Scripts sem navegador (ex.: `curl`) que enviam formulários precisam mandar `Origin`. Integrações usam token Bearer.
