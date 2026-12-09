# Convenções

## Estrutura de pastas
```
public/        ponto de entrada (index.php) e assets
config/        configuração; modulos.php diz quais módulos estão ligados
src/Kernel/    o framework (não é domínio): Http, Container, Config, Events, Auth, Rbac, Audit, Module, Console, Support
src/Shared/    objetos de valor usados por mais de um módulo (Cpf, Dinheiro); PHP puro
src/Modules/   os módulos, cada um completo na própria pasta
resources/views/  layout, menus e componentes comuns das telas
storage/       logs, cache, uploads
tests/         por módulo e do núcleo; tests/Arquitetura guarda as regras do projeto
framework-docs/  esta documentação
```

## Módulos
Cada módulo é uma pasta completa em `src/Modules/<Nome>/`:
```
<Nome>Module.php  rotas, menu, permissões, ligações
Domain/           entidades, objetos de valor, fatos e interfaces de repositório (PHP puro)
Application/      casos de uso, um por intenção
Infrastructure/   repositórios concretos e serviços externos
Presentation/     controllers e comandos
migrations/       tabelas
telas/            "@<Nome>/lista.html.twig"
```
**Regra da dependência:** aponta para dentro. O `Domain` não conhece framework, banco nem HTTP.

**Criar um:** `php bin/console modulo:criar` e o [roteiro](criar-um-modulo.md). **Ligar e desligar:** a linha dele em `config/modulos.php`. A pasta instalada mantém tabelas, permissões e contratos; a linha liga rotas, menu e avisos ([ADR 0018](adr/0018-modulos-completos.md)).

**Modelos:** cadastro simples, `Setores`. Caso completo, com dinheiro e sistema externo, `Pagamentos`. Formulário com muitos campos, `Eventos`.

## Telas
Celular primeiro ([ADR 0014](adr/0014-celular-primeiro.md)), com Bootstrap local ([ADR 0010](adr/0010-bootstrap-local.md)). **Modelos:** `associados/lista.html.twig` (lista) e `identidade/conta.html.twig` (formulário).

```twig
{% extends "layout.html.twig" %}
{% import "componentes/tela.html.twig" as t %}
{% import "componentes/formulario.html.twig" as f %}

{% block topo %}{% include "_nav.html.twig" with {tela: 'Associados'} %}{% endblock %}   {# portal: _nav_portal.html.twig #}

{% block conteudo %}
    {{ t.aviso('certo', sucesso) }}
    <form method="post" action="..." class="cartao">
        {{ f.campo('senha', 'Senha', {}, erros, {type: 'password', required: true}) }}
        <button type="submit" class="btn btn-primary acao-principal">{{ t.icone('mais') }}Salvar</button>
    </form>
{% endblock %}
```

- **Componentes, cores e medidas:** [design system](design-system.md). Exemplos vivos em `/design-system`.
- **Nunca** escreva `style=`, `<script>`, `onclick=`, `<input>`, `<select>` ou `<textarea>` na tela. Um teste recusa.
- **Item no menu:** no `register()` do módulo, `$menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu(rótulo, endereço, ícone, ordem, permissão))`. No portal cabem 4: um destino pode abranger outras telas com `tambem: ['/portal/inscricoes']`, e ele fica marcado nelas.
- O essencial funciona sem JavaScript. A pergunta de confirmação é conforto: quem impede uma ação indevida é o servidor.
- **Datas:** `{{ evento.inicioEm|quando }}` ("quinta, 7 de janeiro, às 9h") e `|dia`. Em colunas e dados técnicos, `|date`.
- **Link para tela de outro módulo:** só se ela existir: `{% if tela_existe('/portal/eventos') %}`.
- **Início do portal:** registre uma fonte em `DestaquesDoPortal`, no `register()`. Modelo: `AgendaDoAssociado`.
- **Uma decisão por tela.** Lista leva ao detalhe; o detalhe tem endereço próprio e a ação. Depois de gravar, responda com redirecionamento 303.
- **Listas** têm busca e páginas: `Entrada::daLista($request)`, `f.busca(...)`, `t.paginas(...)` e, no repositório, `TextoDeBusca` e `Pagina`. Modelo: `Setores`.
- **Filtro de uma lista:** `Entrada::filtroDaLista($request, 'situacao', $opcoes)` e `t.filtros(...)`. Modelo: `Associados`.
- **Lista pequena por natureza**, já na memória: `Pagina::de($linhas, $pagina)` e `TextoDeBusca::acha($termo, $texto)`. Modelo: inscritos de um evento.
- **Diga que deu certo.** Antes de redirecionar, `$this->recados->deixar('Associado cadastrado.')`. Aparece uma vez, no alto da próxima tela. Se algo não saiu como a pessoa esperava, `deixar($texto, 'atencao')`.
- **Só ofereça o que a pessoa pode fazer:** `{% if pode('setores.editar') %}`. É conforto; quem barra é a rota.
- **Algo de outro módulo na tela:** `{% set pagamentos = servico('pagamentos') %}`, nulo se ele estiver desligado.
- **Tela nova** entra em `tests/Modules/<Nome>/telas.json`; fluxo com vários passos, em `tests/celular/fluxos.spec.js`.

### Quando não dá para mostrar a tela
- Registro inexistente ou de outra pessoa: `throw new NaoEncontrado('Não encontramos esta inscrição na sua conta.')`. A tela 404 sai pronta, ou JSON em `/api/`.
- Middleware: `PaginaDeErro::responder($request, $status, $mensagem)`.
- Regra de negócio não atendida: `\DomainException`, mostrada na própria tela com `t.aviso('erro', ...)`.
- Destino recebido de fora (`?para=`): sempre por `CaminhoInterno`, que só aceita telas deste sistema.

**Ver as telas no celular:** depois do push, a verificação do GitHub guarda fotos de cada tela em 4 aparelhos (`gh run download -n telas`). Para rodar na sua máquina, com Node instalado e o banco preparado:
```bash
cd tests/celular && npm ci && npx playwright install chromium webkit && npx playwright test
```

## Regras que viraram teste
Ficam em `tests/Arquitetura` e rodam com `composer test`. Se uma falhar, **corrija o código, não o teste**; a mensagem diz o que fazer.

| Regra | Teste |
|---|---|
| Núcleo não cita módulos; domínio só conhece domínio e `src/Shared`; caso de uso não conhece banco, HTTP nem telas | `CamadasTest` |
| Um módulo usa do outro **só o `Domain`**, e nunca em círculo | `CamadasTest` |
| Só `Entrada` lê a requisição | `RegrasDeCodigoTest` |
| Nenhuma rota de escrita cai, revela avisos ou devolve código ativo diante de conteúdo malicioso | `EntradasHostisTest` (rota nova exige um exemplo em `tests/Modules/<Nome>/exemplos.php`) |
| SQL que serve a todos os bancos suportados | `RegrasDeCodigoTest` e a bateria inteira nos três bancos |
| Sem `\|raw`, sem arquivos de terceiros nas telas, sem caminho de uma máquina | `RegrasDeCodigoTest` |
| Aparência, campos e botões só do [design system](design-system.md); arquivos de terceiros intactos; ícones existem | `TelasTest` |
| Recusa (4xx, 5xx) sai sempre da página de erro padrão | `RegrasDeCodigoTest` |
| Menu só mostra o que a pessoa pode abrir e o que está ligado | `MenuTest` |
| Nada rola para o lado; alvos, letras e olho na senha; campos iguais entre si | `tests/celular`, no GitHub |
| Rota interna exige permissão declarada por um módulo | `RotasTest` |
| Módulo completo na própria pasta; toda rota com frase de auditoria; migration com data e hora | `ModulosTest` |
| O módulo que o gerador cria funciona sem retoque | `GeradorDeModuloTest` |
| Toda tela abre sem erro e **nenhum `GET` altera dados** | `RotasTest`, que visita todas as rotas |
| Desligar qualquer módulo não quebra os outros | `RotasTest` |

Rota nova entra no percurso sozinha. Se tiver um parâmetro com nome inédito, devolva um exemplo em `tests/Modules/<Nome>/preparo.php`.

## Rotas
Declaradas no `register()` do módulo via `RouteCollector`:
```php
$routes->get('/associados', [AssociadoController::class, 'index'], [
    'permission' => 'associados.ver',
    'auditoria' => ['Consulta de dados pessoais', 'Consultou a lista de associados.'],
]);
```
- Sem `public` nem permissão satisfeita ⇒ **negado** (regra "negar por padrão").
- `['public' => true]` ⇒ página aberta (sem login).
- `['permission' => '<modulo>.<acao>']` ⇒ exige a permissão no RBAC central.
- `['area' => 'portal']` ⇒ associado logado, sobre os próprios dados.
- `['area' => 'conta']` ⇒ qualquer pessoa que entrou (equipe ou portal), sobre a própria conta.
- `['auditoria' => [operação, frase]]` ⇒ obrigatório em toda rota: como ela aparece na trilha. Com `{id}` no endereço, também o tipo do registro. Ver [Auditoria](#auditoria).
- `['endereco_secreto' => true]` ⇒ quem conhece o endereço entra (convite, comprovante, link de senha). A auditoria não guarda o endereço aberto.
- `['origem_externa' => true]` ⇒ dispensa a verificação de origem (CSRF). Só para rotas de máquina que conferem a autenticidade por outro meio ([ADR 0005](adr/0005-csrf-por-verificacao-de-origem.md)).
- Alteração de dados **nunca** em rota `GET`: a proteção contra CSRF só age em métodos de escrita.

## Ler dados de fora
Toda entrada é hostil ([ADR 0006](adr/0006-entrada-hostil.md)). Um só jeito de ler:
```php
$entrada = Entrada::doFormulario($request);   // ou doEndereco($request), ou de($json)

try {
    $id = $this->cadastrar->executar($entrada->ler(static fn (Leitor $l): NovoEvento => new NovoEvento(
        titulo: $l->texto('titulo', 'Título', 150),
        vagas: $l->inteiroOpcional('vagas', 'Vagas', 0, 100000),
        taxa: $l->textoOpcional('taxa', 'Taxa', 20, new Aceito(Dinheiro::deTexto(...))) ?? '',
    )));
} catch (\DomainException | \InvalidArgumentException $e) {
    return $this->formulario($entrada->valores(), $e->getMessage(), $entrada->erros());
}
```
- A regra de negócio mora no **objeto de valor**; `Aceito` a reaproveita no campo. O caso de uso confere de novo, porque também atende API, CLI e integrações.
- Senha se lê com `segredo()`: não é alterada nem volta para a tela.
- Não "limpe" o conteúdo: `<`, `'` e `"` são legítimos, e o Twig os neutraliza na saída.
- Texto externo que vai para log ou auditoria passa por `Texto::paraRegistro()`.
- Na tela, use `componentes/formulario.html.twig`: liga rótulo, campo e erro para leitores de tela.

## Datas e fuso
- O fuso do clube vem de `APP_TIMEZONE` (padrão `America/Sao_Paulo`) e é aplicado na inicialização, qualquer que seja o do servidor.
- **Horários digitados** (início do evento, prazo de inscrição) são gravados e lidos na hora do clube.
- **Momentos registrados pelo sistema** (cadastro, pagamento, exclusão) são gravados em **UTC** com `Carimbo::gravar()` e lidos com `Carimbo::ler()`. O horário vem do relógio da aplicação, nunca do banco. O Twig converte para a hora do clube.

## Banco de dados
Suportados: **SQLite, PostgreSQL e MariaDB** ([ADR 0007](adr/0007-banco-substituivel.md), com as regras de SQL).

**Repositório:** `$this->connection->db()` devolve a conexão DBAL. Use `insert()`, `update()`, `fetchAssociative()` e `executeStatement()` com `?`. Modelo: `SqlEventoRepository`.

**Nova tabela ou coluna:** crie `migrations/2026_12_08_170000_assunto.php` na pasta do módulo, com a data e a hora de agora. O que o clube precisa desde o primeiro dia vai em `dados()`. Modelo: `Setores`.
```php
return new class () extends Migration {
    public function estrutura(Esquema $esquema): void
    {
        $esquema->alterar('associados', static function (Tabela $t): void {
            $t->texto('apelido', 50, opcional: true);
        });
    }
};
```
Migration publicada nunca muda. Para recomeçar o banco de desenvolvimento: `composer recriar`.

**Testar em outro banco na sua máquina** (sem isso, usa SQLite em memória):
```bash
TEST_DB_DSN="mariadb:host=127.0.0.1;port=3306" TEST_DB_USER=... TEST_DB_PASS=... composer test
```
O usuário precisa poder criar bancos. Só bancos `clube_teste_*`, criados pelos testes, são usados e apagados.

## Entrar e confirmar identidade
- Novo meio de login: siga o roteiro do [módulo Identidade](modulos/identidade.md#acrescentar-um-meio). Nunca confira senha fora dele.
- Regra sobre quem pode mexer em quem: `Autoridade`, no módulo Identidade ([ADR 0019](adr/0019-administracao-de-contas.md)). Nunca a repita em uma tela.
- Ação sensível que precisa de "é você mesmo?": injete `ConfirmacaoDeIdentidade`. Modelo: `TrocarSenha`.

## Trabalho fora da tela
Falar com outro sistema, enviar mensagem, conferir algo de tempos em tempos: é uma **tarefa automática**, nunca parte do clique nem um agendamento novo no servidor. Como fazer: [tarefas](modulos/tarefas.md#criar-uma-tarefa-no-seu-módulo). Modelo: `AtualizarMensalidades`.

## E-mail
Uma `Tarefa` que monta uma `Carta` e chama `Correio::enviar`. Nunca durante o clique. Endereços saem de `EnderecoOficial::completo('/caminho')`, nunca da requisição. Ofereça na tela só se `Correio::ligado()`. Modelo: `EnviarLinkDeSenha`.

## Configuração que pode estar errada
Se o seu módulo tem algo que não pode ir assim para o uso real (um simulador ligado, uma chave vazia), diga em `ConferenciaDoAmbiente::registrar(...)`. Aparece em `ambiente:conferir`. Modelo: `PagamentosModule`.

## Outro sistema
Uma porta no `Domain` de quem precisa, um módulo que traduz, um adaptador simulado e a mesma bateria de contrato para todos. As telas leem uma cópia nossa, com a data. Modelo: [Mensalidades](modulos/mensalidades.md) e [Legado](modulos/legado.md).

## Recado para a equipe
Um módulo mostra um aviso no topo das telas internas registrando uma fonte em `AvisosInternos`, no `register()`. Modelo: `AvisoDeInscricoesBarradas`.

## Nomes e estilo
- **PSR-12** (verificado por `composer cs`).
- **PSR-4**: namespace `Clube\` → `src/`.
- Código do domínio em português do negócio (Associado, Mensalidade); termos técnicos do framework em inglês quando for padrão da linguagem (Repository, Middleware).
- `declare(strict_types=1)` em todo arquivo PHP.

## Eventos
- **Eventos de domínio**: fato de negócio (`AssociadoCadastrado`). Disparados pelos casos de uso.
- A **auditoria** assina esses eventos no núcleo — não chame auditoria à mão. Cada evento traz os detalhes no `fato()`.
- Entre módulos, prefira eventos. Quando precisar consultar, use só as interfaces do `Domain` do outro módulo.

## Auditoria
A trilha se preenche sozinha, com o que o evento e a rota dizem ([ADR 0015](adr/0015-auditoria-detalhada.md)).

**No evento de domínio**, a frase e o fato:
```php
public function fato(): Fato
{
    return Fato::sobre('Alterou', 'Associado', $this->associadoId, $this->nome, '/associados/' . $this->associadoId)
        ->mudando($this->antes, $this->depois);   // só o que mudou é guardado
}
```
- `->sensivel()` em exclusão, cancelamento, dinheiro a devolver, senha e mudança de acesso; `->porque($motivo)` quando houver motivo.
- O antes e depois vêm de `paraAuditoria()`, no agregado: campo como a pessoa lê => valor como a pessoa lê. CPF com `mascarado()`; nunca senha, código ou credencial.
- No caso de uso, guarde o antes, altere e **só anuncie se algo mudou**. Modelo: `SalvarSetor`.

**Na rota:**
- Mostra dado de uma pessoa? A operação **termina em "dados pessoais"** (`Consulta de dados pessoais`). É isso que faz a abertura da tela ser registrada; as outras não são.
- Tem `{id}`? O terceiro item é o tipo do registro, **igual ao do `Fato`**: `['Consulta de dados pessoais', 'Consultou a ficha de um associado.', 'Associado']`.

**Pedir o motivo** de algo grave: uma rota `GET` mostra `justificar.html.twig`, e o `POST` lê com `$l->justificativa()`. Modelo: `EventoController::cancelar`. Use pouco: motivo pedido para tudo vira "ok ok ok".

**Histórico na ficha:** `{{ t.historico('Associado', a.id) }}`. Só aparece para quem pode ver a auditoria.

**Baixar uma planilha:** `Planilha::baixar(arquivo, cabeçalhos, linhas)`. Abre certo no Excel em português e neutraliza fórmulas. Exportar dado pessoal é um evento de domínio sensível. Modelo: `AuditoriaExportada`.
