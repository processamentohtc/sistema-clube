# Módulo Identidade

Quem é a pessoa e como ela prova. Decisões em [ADR 0008](../adr/0008-meios-de-autenticacao.md) (entrar) e [ADR 0012](../adr/0012-confirmacao-facial.md) (confirmar uma ação).

> **Estado:** há um meio real, **e-mail e senha**. O sistema está pronto para outros (chave de acesso, código, PIN, rosto), inclusive em várias etapas e como segundo fator, o que foi provado com meios fictícios nos testes.

## Quem faz o quê
| Pergunta | Onde | Muda com um meio novo? |
|---|---|---|
| **Quem é?** | `MeioDeAutenticacao`, um adaptador por meio | sim, só aqui |
| **Pode tentar?** | `FreioDeTentativas` (limites em `config/autenticacao.php`) | não |
| **Falta algo?** | `Acesso` (etapas, conta ativa, segundo fator por papel) | não |
| **Continua sendo ela?** | `SessionAuth` (web) e `TokenAuth` (máquina) | não |
| **O que pode?** | RBAC central | não |

## Entrar
1. `/entrar` mostra os meios ligados que identificam a pessoa sozinhos. Com `?para=/portal/eventos/3`, a pessoa vai para essa tela depois de entrar; só telas deste sistema são aceitas.
2. O meio responde: **identificada**, **recusada** ou **continuar** (falta uma etapa dele, como responder a um desafio).
3. Se a função da pessoa exige segundo fator, ela escolhe outro meio em `/entrar/continuar`. Repetir o mesmo não vale.
4. Só então a sessão é aberta. Uma entrada pela metade não dá acesso a nada e vence em 5 minutos.

A resposta é a mesma para conta inexistente e prova errada, no texto e no tempo. Depois que a pessoa venceu o primeiro fator, as tentativas seguintes contam em **qualquer rede**: trocar de rede não rende mais chances.

## Credenciais
Tabela `credenciais`: uma pessoa, vários meios, cada um revogável. Guarda hash ou chave pública, nunca o segredo. A conta de integração não tem credencial de pessoa: só entra por token de API.

## A primeira conta
`php bin/console conta:administrador` pergunta nome, e-mail e senha. É o caminho em uma instalação de verdade, onde os dados de demonstração são recusados. Em desenvolvimento, as contas prontas estão em `Infrastructure/ContasDeDemonstracao.php`.

## Administrar contas e papéis
Regras e motivos no [ADR 0019](../adr/0019-administracao-de-contas.md).

| Tela | Permissão |
|---|---|
| `/gestao/usuarios`: lista, com busca por nome ou e-mail, e a conta de cada pessoa | `identidade.ver` |
| criar, editar, desativar, reativar e gerar link de senha | `identidade.editar` |
| `/gestao/associados/{id}/acesso`: dar a um associado acesso ao portal (há um botão no cadastro dele) | `identidade.editar` |
| `/gestao/papeis`: o que cada papel permite | `identidade.papeis` |
| tornar ou deixar de ser administrador | `identidade.papeis`, **sendo administrador** e confirmando a própria senha |

Ao nascer, só o administrador tem essas permissões. Para a secretaria criar acessos de associados, dê `identidade.ver` e `identidade.editar` ao papel dela: ela não consegue passar do que já pode.

**Pessoa nova:** criar a conta → escolher os papéis → "Link para criar a senha" → enviar pelo WhatsApp → a pessoa cria a senha e entra.

**Esqueceu a senha:** o mesmo link, pela conta da pessoa. A tela de entrar orienta a pedir à secretaria.

**Saiu do clube:** desativar a conta. Se for um associado, excluir o cadastro dele já desativa o acesso ao portal.

## Acrescentar um meio
1. Crie uma classe que implementa `MeioDeAutenticacao` (modelo: `MeioSenha`; em duas etapas: `tests/.../MeioCracha`).
2. Crie a tela dela, só com os campos, em `telas/meios/` do módulo.
3. Inclua a classe em `meios`, em `config/autenticacao.php`.
4. Estenda `ContratoDoMeioTestCase`: os testes obrigatórios já estão lá.

Nada mais muda. Se o meio tiver várias credenciais por pessoa (ex.: uma chave por aparelho), o repositório `Credenciais` precisará de métodos para isso; a tabela já comporta.

## Segundo fator por papel
`segundo_fator.papeis`, em `config/autenticacao.php`. **Cuidado:** quem tem o papel e não tem um segundo meio cadastrado **não entra**. Deixe vazio enquanto só existir a senha.

## Confirmar a identidade antes de uma ação
`ConfirmacaoDeIdentidade` pergunta "é você mesmo?" sem abrir sessão e vale só para a ação em andamento. Quem pede não sabe qual meio foi usado. Primeiro uso: **trocar a própria senha**. É a porta que o cardápio digital e a confirmação por rosto vão usar.

Hoje ela aceita meios de **uma etapa**. Um meio em duas etapas (como a chave de acesso) é tratado como recusa; quando o primeiro chegar, este contrato ganha o passo de iniciar.

## Minha conta
`/conta`, para qualquer pessoa que entrou (equipe ou portal), nunca para token de máquina. Trocar a senha:
- pede a senha atual, mesmo com a sessão aberta;
- exige 10 caracteres e recusa as óbvias, sem obrigar símbolos;
- **encerra as sessões dos outros aparelhos**; este continua.

## Duração da sessão
Termina depois de **duas horas sem uso** (`sessao_minutos`, em `config/autenticacao.php`). Qualquer tela aberta renova. Cinco minutos antes, uma pergunta oferece continuar (`GET /sessao`); se a pessoa não estiver, o que ela escreveu continua na tela para copiar. Os arquivos ficam em `storage/sessoes`: na pasta do sistema operacional, uma faxina os apagaria em 24 minutos, sem aviso.

## Auditoria
Entrada realizada (com os meios usados), recusada (sem guardar o que foi digitado), identidade confirmada ou não e senha trocada. Saída e bloqueios aparecem como acessos.

## E-mail
Com o [correio](../adr/0021-correio.md) configurado:
- **Esqueci minha senha** (`/esqueci`), na tela de entrar. Responde sempre a mesma coisa, exista a conta ou não. O link vale uma hora.
- **Link enviado por e-mail** pela equipe: quem gera não o vê. O outro caminho, gerar e entregar por mensagem, continua.
- **Avisos à dona da conta:** link gerado por outra pessoa, senha trocada, papéis ou acesso de administrador mudados, e-mail trocado (este, no endereço antigo).

Sem correio, a tela de entrar manda procurar a secretaria, e nada mais muda.

## Ainda não existe
- Um segundo meio real de entrar, além da senha.

## Verificado
Navegador: entrada com a senha migrada, e-mail com maiúsculas, troca de senha com erro e com sucesso; um segundo aparelho logado foi desconectado; token de máquina recebeu 403 em `/conta`. Testes: `AcessoTest`, `MeioSenhaTest`, `MeiosFicticiosTest`.
