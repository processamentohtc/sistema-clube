# Convenções

## Estrutura de pastas
```
public/        ponto de entrada (index.php) e assets
config/        configuração (data-driven): app.php, container.php
src/Kernel/    o framework (não é domínio): Http, Container, Config, Events, Auth, Rbac, Audit, Module, Console, Support
src/Shared/    objetos de valor usados por mais de um módulo (Cpf, Dinheiro); PHP puro
src/Modules/   bounded contexts (Hello, Associados, ...)
resources/views/  templates Twig
storage/       logs, cache, uploads
tests/         por módulo e do núcleo; tests/Arquitetura guarda as regras do projeto
framework-docs/  esta documentação
```

## Camadas de um módulo (DDD)
Cada módulo em `src/Modules/<Nome>/` tem:
```
Domain/          entidades, objetos de valor, agregados, eventos de domínio, interfaces de repositório (PHP puro)
Application/     casos de uso (um por intenção), DTOs, handlers
Infrastructure/  repositórios concretos (ORM), gateways, mapeamentos
Presentation/    controllers (web/api), rotas, permissões declaradas
```
**Regra da dependência:** aponta para dentro. O `Domain` não conhece framework, banco nem HTTP.

## Criar um módulo
1. Crie `src/Modules/<Nome>/` com as camadas acima.
2. Crie a classe do módulo implementando `ModuleInterface` (veja `Modules/Hello/HelloModule.php`): declare rotas, ouvintes de evento e (no MVP) permissões.
3. Adicione a classe em `config/app.php` na lista `modules`.
4. Pronto — o núcleo carrega. Remover da lista desativa sem afetar nada.

**Módulo de referência: `Pagamentos`.** É o mais recente e completo: domínio puro, porta e adaptadores, caso de uso com transação, eventos auditados, funcionamento com o módulo desligado e testes pela porta HTTP. Na dúvida, copie o jeito dele. Para **formulário**, copie `EventoController` e `eventos/form.html.twig`.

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
- **Item no menu:** no `register()` do módulo, `$menu->adicionar(Navegacao::EQUIPE, new ItemDeMenu(rótulo, endereço, ícone, ordem, permissão))`. No portal cabem 4.
- O essencial funciona sem JavaScript. A pergunta de confirmação é conforto: quem impede uma ação indevida é o servidor.
- **Datas:** `{{ evento.inicioEm|quando }}` ("quinta, 7 de janeiro, às 9h") e `|dia`. Em colunas e dados técnicos, `|date`.
- **Link para tela de outro módulo:** só se ela existir: `{% if tela_existe('/portal/eventos') %}`.
- **Início do portal:** registre uma fonte em `DestaquesDoPortal`, no `register()`. Modelo: `AgendaDoAssociado`.
- **Uma decisão por tela.** Lista leva ao detalhe; o detalhe tem endereço próprio e a ação. Depois de gravar, responda com redirecionamento 303.
- **Tela nova** entra em `tests/celular/telas.spec.js`; fluxo com vários passos, em `fluxos.spec.js`.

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
| Nenhuma rota de escrita cai, revela avisos ou devolve código ativo diante de conteúdo malicioso | `EntradasHostisTest` (rota nova exige um exemplo válido) |
| SQL que serve a todos os bancos suportados | `RegrasDeCodigoTest` e a bateria inteira nos três bancos |
| Sem `\|raw`, sem arquivos de terceiros nas telas, sem caminho de uma máquina | `RegrasDeCodigoTest` |
| Aparência, campos e botões só do [design system](design-system.md); arquivos de terceiros intactos; ícones existem | `TelasTest` |
| Recusa (4xx, 5xx) sai sempre da página de erro padrão | `RegrasDeCodigoTest` |
| Menu só mostra o que a pessoa pode abrir e o que está ligado | `MenuTest` |
| Nada rola para o lado; alvos, letras e olho na senha; campos iguais entre si | `tests/celular`, no GitHub |
| Rota interna exige permissão cadastrada no `Seeder` | `RotasTest` |
| Toda tela abre sem erro e **nenhum `GET` altera dados** | `RotasTest`, que visita todas as rotas |
| Desligar qualquer módulo não quebra os outros | `RotasTest` |

Rota nova entra no percurso sozinha. Se tiver um parâmetro com nome inédito, acrescente um exemplo em `SistemaCompletoTestCase::preencher()`.

## Rotas
Declaradas no `register()` do módulo via `RouteCollector`:
```php
$routes->get('/associados', [AssociadoController::class, 'index'], ['permission' => 'associados.ver']);
$routes->get('/evento/{slug}', [EventoPublicoController::class, 'show'], ['public' => true]);
```
- Sem `public` nem permissão satisfeita ⇒ **negado** (regra "negar por padrão").
- `['public' => true]` ⇒ página aberta (sem login).
- `['permission' => '<modulo>.<acao>']` ⇒ exige a permissão no RBAC central.
- `['area' => 'portal']` ⇒ associado logado, sobre os próprios dados.
- `['area' => 'conta']` ⇒ qualquer pessoa que entrou (equipe ou portal), sobre a própria conta.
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

**Nova tabela ou coluna:** crie `database/migrations/NNNN_assunto.php`. Modelo: `0002_inscricoes_barradas.php`.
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
- Ação sensível que precisa de "é você mesmo?": injete `ConfirmacaoDeIdentidade`. Modelo: `TrocarSenha`.

## Recado para a equipe
Um módulo mostra um aviso no topo das telas internas registrando uma fonte em `AvisosInternos`, no `register()`. Modelo: `AvisoDeInscricoesBarradas`.

## Nomes e estilo
- **PSR-12** (verificado por `composer cs`).
- **PSR-4**: namespace `Clube\` → `src/`.
- Código do domínio em português do negócio (Associado, Mensalidade); termos técnicos do framework em inglês quando for padrão da linguagem (Repository, Middleware).
- `declare(strict_types=1)` em todo arquivo PHP.

## Eventos
- **Eventos de domínio**: fato de negócio (`AssociadoCadastrado`). Disparados pelos casos de uso.
- A **auditoria** assina esses eventos no núcleo — não chame auditoria à mão.
- Entre módulos, prefira eventos. Quando precisar consultar, use só as interfaces do `Domain` do outro módulo.
