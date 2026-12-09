# ADR 0019 — Quem administra contas, e até onde vai

- **Data:** 2026-12-08
- **Status:** aceito e em uso. Complementa os ADRs 0008 (meios de entrar) e 0018 (módulos). Uso em [módulo Identidade](../modulos/identidade.md).

## Contexto
Faltavam telas para criar contas, escolher papéis e redefinir senhas. É o ponto mais sensível do sistema: quem recebe a permissão de "editar usuários" e encontra uma brecha vira administrador.

## Decisão
1. **Ninguém dá o que não tem nem mexe em quem pode mais.** Uma regra só (`Autoridade`), no caso de uso, e não na tela. Vale para dar um papel, mudar o que ele permite, editar uma conta e gerar um link de senha.
2. **Ninguém muda o próprio acesso.** Nem para menos. Consequência: sempre sobra um administrador.
3. **Administrador é mais do que ter todas as permissões:** vale também para os módulos que ainda virão. Só outro administrador dá ou tira esse acesso, **confirmando a própria senha**. A mesma confirmação é pedida para gerar o link de senha de um administrador.
4. **Quem administra nunca conhece a senha dos outros.** A pessoa recebe um **link** e cria a dela.
   - Vale 48 horas e uma vez só; um novo cancela o anterior.
   - O banco guarda só o resumo (SHA-256) do código: quem o ler não consegue usar o link.
   - Abrir não gasta: aplicativos de mensagem abrem endereços sozinhos, para mostrar a prévia.
   - A senha antiga continua valendo até o uso. Depois dele, todas as sessões são encerradas.
5. **Conta não se apaga, se desativa.** A auditoria se refere a ela. A pessoa sai na hora de todos os aparelhos. Associado excluído tem a conta do portal desativada junto.
6. **Dá-se o papel, nunca a permissão solta.** Os papéis do sistema (Secretaria, Integração) não mudam de nome nem somem, mas o clube decide o que permitem.
7. **Conta da equipe e conta do portal são separadas.** A de um associado nunca recebe papel da equipe. Quem é associado **e** funcionário tem duas contas, com e-mails diferentes.
8. **Endereço secreto não entra na auditoria.** Convite, comprovante e link de senha abrem para quem conhece o endereço. A trilha guarda só o modelo (`/senha/{chave}`), marcado na rota com `'endereco_secreto' => true`.

## Alternativas
| Opção | Por que não |
|---|---|
| O administrador define uma senha provisória | ele a conhece, e muita gente nunca a troca |
| Enviar a senha ou o link por e-mail | depende do envio de e-mails, que ainda não existe. O link serve aos dois: quando houver, muda só quem o entrega |
| Só administradores mexem em contas | a secretaria precisaria chamá-los a cada associado que esquece a senha |
| Exigir a senha em toda mudança | cansa, e a pessoa passa a digitá-la sem pensar |

## Riscos que ficam
- **Quem gera um link poderia usá-lo** e entrar como a pessoa. A regra 1 limita a quem pode menos, e a geração fica na auditoria com o nome de quem fez. Com e-mail configurado, a dona da conta é avisada, e o link pode ir direto a ela, sem que quem gera o veja ([ADR 0021](0021-correio.md)).
- **Registros do servidor web** costumam guardar endereços completos. O modelo de configuração do nginx os omite, e o ensaio de instalação confere.
- **Dois administradores tirando o acesso um do outro no mesmo instante** poderiam ficar os dois sem ele. É improvável e tem conserto: `php bin/console conta:administrador`, no servidor.

## Travas
`AdministracaoDeContasTest` faz 15 tentativas de ganhar acesso indevido, e confere o link, a confirmação da senha e a saída imediata. Cinco regras foram desligadas de propósito, uma de cada vez, para confirmar que o teste acusa: duas não eram acusadas, e os casos que faltavam foram acrescentados.
