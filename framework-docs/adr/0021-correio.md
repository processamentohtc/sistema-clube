# ADR 0021 — E-mail: pela fila, em texto simples e só do essencial

- **Data:** 2026-12-08
- **Status:** aceito e implementado (fase E7)

## Contexto
Quem esquecia a senha dependia da secretaria, e ninguém ficava sabendo quando o próprio acesso mudava. As duas coisas pedem e-mail. O servidor de e-mail é de terceiros: demora, recusa, sai do ar.

## Decisão
1. **Porta `Correio`**, com três adaptadores: servidor SMTP (biblioteca Symfony Mailer), arquivo (desenvolvimento) e desligado. Sem configuração, as telas não oferecem o que depende de e-mail, e o resto funciona.
2. **Só se envia de dentro de uma [tarefa automática](0020-tarefas-automaticas.md).** A pessoa não espera, e a falha é repetida.
3. **O link de senha nasce na hora do envio.** Não passa pela fila, e o banco continua guardando só o resumo dele ([ADR 0019](0019-administracao-de-contas.md)).
4. **Os endereços das mensagens saem de `APP_URL`**, nunca do que o navegador informou. Quem forjasse o cabeçalho `Host` receberia o link de outra pessoa.
5. **Texto simples.** Abre igual em todo aparelho, o leitor de tela lê bem, e o endereço do link fica à vista, o que ajuda quem desconfia de golpe.
6. **"Esqueci minha senha" não diz se a conta existe**, nem na resposta nem no tempo que ela leva. Três mensagens por hora para a mesma conta, 20 pedidos por hora da mesma rede. O link vale uma hora.
7. **A dona da conta é avisada** quando alguém gera um link para ela, muda o acesso ou o e-mail dela, e quando a senha muda. A troca de e-mail é avisada **no endereço antigo**.

## Riscos que ficam
- Quem invade a caixa de e-mail de alguém consegue trocar a senha dessa pessoa aqui, inclusive a de um administrador. O segundo fator ([ADR 0008](0008-meios-de-autenticacao.md)) resolve quando houver outro meio além da senha.
- O servidor aceitar a mensagem não garante a entrega. SPF, DKIM e DMARC são configurados no domínio do clube ([guia](../instalar.md#6-e-mail)).
- Uma mensagem pode chegar duas vezes, se o servidor cair entre enviar e anotar. Vale o último link.
