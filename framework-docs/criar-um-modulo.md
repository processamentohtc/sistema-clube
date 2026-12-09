# Criar um módulo: do pedido à publicação

Roteiro para quem nunca viu o projeto, pessoa ou IA. Siga na ordem. O porquê da estrutura está no [ADR 0018](adr/0018-modulos-completos.md).

## 1. Entender o pedido
Responda por escrito, em `framework-docs/modulos/<nome>.md`, antes de programar:
- Para que serve e **quem usa** (equipe, associado, convidado, outro sistema)?
- Que registros guarda? Algum é **dado pessoal**? Se sim, por que precisa dele?
- O que **não pode** acontecer? Essas são as regras do domínio.
- Usa algo de outro módulo? Outro módulo precisa saber do que acontece aqui?
- O que é decisão do clube e ainda não foi respondido? Registre em [planejamento](planejamento.md), em "Perguntas em aberto".

## 2. Criar o esqueleto
```bash
php bin/console modulo:criar Quadras Quadra --feminino --icone=local
composer dump-autoload
php bin/console db:migrate
composer verificar
```
Nomes com acento nas telas: `modulo:criar Reunioes Reuniao --plural="reuniões" --singular="reunião" --feminino`. Veja tudo com `modulo:criar --help`.

O resultado **já funciona e passa em todas as verificações**: cadastro com lista, busca sem acento, páginas, formulário, exclusão que preserva o histórico, permissões, menu, auditoria, testes, dados de demonstração e documentação. Abra `/gestao/quadras`.

**Quando não usar o gerador:** módulo sem cadastro próprio, como o Portal. Copie a estrutura do mais parecido.

## 3. O que há em cada pasta
```
src/Modules/Quadras/
  QuadrasModule.php    o que o módulo oferece: rotas, menu, permissões, ligações
  Domain/              a regra do negócio, em PHP puro: Quadra, QuadraRepository, fatos
  Application/         um caso de uso por intenção: SalvarQuadra, ExcluirQuadra
  Infrastructure/      banco e serviços externos: SqlQuadraRepository
  Presentation/        controllers e comandos
  migrations/          as tabelas do módulo
  telas/               "@Quadras/lista.html.twig"
tests/Modules/Quadras/
  QuadrasTest.php      o comportamento
  exemplos.php         um envio válido por rota de escrita, que será atacado
  telas.json           telas conferidas em tamanho de celular
  preparo.php          só se houver parâmetro de endereço além de {id}: devolve um exemplo
framework-docs/modulos/quadras.md
```
Fora daí, só muda a linha em `config/modulos.php`, que o comando escreve.

## 4. Pôr as regras do caso
Nesta ordem, rodando `composer test` a cada passo:

1. **Domínio.** Acrescente os campos em `Domain/Quadra.php` e recuse ali o que não pode existir. Valor com regra própria (CPF, dinheiro, e-mail) é um objeto: veja `src/Shared`.
2. **Tabela.** Enquanto o módulo não foi publicado, edite a migration criada e rode `composer recriar`. Depois de publicado, sempre uma migration nova, com data e hora no nome.
3. **Repositório.** Grave e leia os campos novos. SQL padrão ([ADR 0007](adr/0007-banco-substituivel.md)).
4. **Caso de uso.** Um por intenção ("reservar", "cancelar"), não um por tabela. Grava em conjunto com `Transacao` e anuncia o fato com um evento. Campo novo entra também em `paraAuditoria()`, para aparecer no antes e depois.
5. **Entrada.** Leia só com `Entrada`, no controller ([exemplo](convencoes.md#ler-dados-de-fora)).
6. **Telas.** Só componentes do [design system](design-system.md). Pense primeiro no celular.
7. **Testes.** O caminho feliz, cada recusa e quem **não** pode fazer.

**Dados com que o clube começa** (como os setores) vão em `dados()` da migration. Dados fictícios, na classe `...DeDemonstracao`.

## 5. Conversar com o resto do sistema

| Preciso | Como | Modelo |
|---|---|---|
| Usar dados de outro módulo | peça no construtor a interface do `Domain` dele | `AgendaDoAssociado` usa `EventoRepository` |
| Reagir ao que outro módulo fez | `$events->listen(Fato::class, ...)` no `register()` | `PagamentosModule` |
| Mostrar algo meu na tela de outro | `ServicosDeTela`; na tela, `servico('pagamentos')` | `PagamentosModule` |
| Link para a tela de outro | `{% if tela_existe('/gestao/eventos') %}` | `eventos/publico_detalhe` |
| Avisar a equipe no topo das telas | `AvisosInternos` | `AvisoDeInscricoesBarradas` |
| Cartão no início do associado | `DestaquesDoPortal` | `AgendaDoAssociado` |
| Pedir o motivo de algo grave | `justificar.html.twig` e `$l->justificativa()` | `EventoController` |
| Baixar uma planilha | `Planilha` | `AuditoriaController` |
| Fazer algo fora da tela, ou de tempos em tempos | uma `Tarefa`, em `RegistroDeTarefas` ([como](modulos/tarefas.md)) | `AtualizarMensalidades` |
| Saber se as mensalidades estão em dia | `MensalidadesRepository`; na dúvida, não restrinja | ficha do associado |
| Enviar um e-mail | uma `Tarefa` com `Carta` e `Correio` ([regras](convencoes.md#e-mail)) | `EnviarLinkDeSenha` |
| Guardo dados de uma pessoa | `DadosPessoais::registrar(...)`, para a cópia a que ela tem direito | `InscricoesModule` |
| Uma configuração minha pode estar errada | `ConferenciaDoAmbiente::registrar(...)` | `PagamentosModule` |
| Comando no terminal | `comandos()` | `CriarAdministradorCommand` |
| Falar com um sistema de fora | interface no `Domain`, adaptador real e simulado na `Infrastructure` | `GatewayPagamento`, `FonteDeMensalidades` |
| Escolher a implementação por configuração | função em `ligacoes()` | `PagamentosModule` |

Nunca use a tabela, o repositório ou o controller de outro módulo. Nunca crie dependência em círculo: um dos lados vira evento.

## 6. Permissões
- Nome: `modulo.acao`, com a descrição que a pessoa lê.
- **Privado por padrão:** sem papéis, só o administrador. Conceda com `[Papel::Secretaria]` se o clube pediu.
- `db:migrate` cria a permissão uma vez. Mudar os papéis no código depois **não** altera um banco existente: a decisão passa a ser do clube.
- Depois de publicado, o administrador concede as permissões em **Usuários → Papéis e permissões**. O módulo aparece lá sozinho, com o `titulo()` dele.
- Na tela, mostre só o que a pessoa pode: `{% if pode('quadras.editar') %}`.

## 7. Antes de publicar
- [ ] `composer verificar` passa.
- [ ] Toda rota tem permissão ou área, e uma frase de auditoria que um leigo entende.
- [ ] Endereço que abre para quem o conhece tem `'endereco_secreto' => true`.
- [ ] Dado pessoal: só o necessário. Na auditoria, CPF mascarado e nunca senha ou código; tela que mostra dado de alguém tem operação terminada em "dados pessoais" ([regras](convencoes.md#auditoria)).
- [ ] `telas.json` lista as telas novas; a documentação do módulo está completa.
- [ ] Desligar o módulo em `config/modulos.php` não quebra nada (um teste confere).
- [ ] Ramo próprio → push → verificação do GitHub verde → fotos das telas olhadas (`gh run download -n telas`) → `main` → push nos dois repositórios.

## Se algo falhar
A mensagem do teste de arquitetura diz o que fazer. **Corrija o código, não o teste.**

| Mensagem | Causa comum |
|---|---|
| "precisa ter a classe ...Module" | pasta em `src/Modules` sem a classe, ou faltou `composer dump-autoload` |
| "é ligado por X e por Y" | dois módulos dizem cumprir o mesmo contrato |
| "Acrescente um envio válido" | rota de escrita nova sem exemplo em `exemplos.php` |
| "Duas migrations com o mesmo nome" | migration copiada sem trocar a data e a hora |
