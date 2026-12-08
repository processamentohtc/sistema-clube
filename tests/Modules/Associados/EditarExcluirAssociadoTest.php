<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Associados;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Application\AtualizacaoAssociado;
use Clube\Modules\Associados\Application\CadastrarAssociado;
use Clube\Modules\Associados\Application\EditarAssociado;
use Clube\Modules\Associados\Application\ExcluirAssociado;
use Clube\Modules\Associados\Application\NovoAssociado;
use Clube\Modules\Associados\Domain\AssociadoAtualizado;
use Clube\Modules\Associados\Domain\AssociadoExcluido;
use Clube\Modules\Associados\Domain\SituacaoAssociado;
use Clube\Modules\Associados\Infrastructure\SqlAssociadoRepository;
use Clube\Modules\Associados\Infrastructure\SqlCategoriaRepository;
use Clube\Tests\BancoDeTeste;
use DomainException;
use PHPUnit\Framework\TestCase;

final class EditarExcluirAssociadoTest extends TestCase
{
    private SqlAssociadoRepository $repositorio;
    private EventDispatcher $eventos;
    private CadastrarAssociado $cadastrar;
    private EditarAssociado $editarAssociado;
    private ExcluirAssociado $excluirAssociado;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 3);
        $config = new Config(['database' => BancoDeTeste::vazio()], $raiz);
        $conexao = new Connection($config);
        BancoDeTeste::migrar($conexao);

        $this->repositorio = new SqlAssociadoRepository($conexao);
        $this->eventos = new EventDispatcher();
        $this->cadastrar = new CadastrarAssociado($this->repositorio, $this->eventos);
        $this->editarAssociado = new EditarAssociado($this->repositorio, new SqlCategoriaRepository($conexao), $this->eventos);
        $this->excluirAssociado = new ExcluirAssociado($this->repositorio, $this->eventos);
    }

    private function cadastrarDemo(): int
    {
        return $this->cadastrar->executar(new NovoAssociado(
            nome: 'Carlos Andrade',
            cpf: '529.982.247-25',
            email: 'carlos@exemplo.com',
            telefone: null,
            categoriaId: null,
            dependentes: [['nome' => 'João Andrade', 'parentesco' => 'Filho']],
            consentimentoLgpd: true,
        ));
    }

    public function testEditaDadosSituacaoEDependentesEEmiteEvento(): void
    {
        $id = $this->cadastrarDemo();

        $capturado = null;
        $this->eventos->listen(
            AssociadoAtualizado::class,
            function (AssociadoAtualizado $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $this->editarAssociado->executar($id, new AtualizacaoAssociado(
            nome: 'Carlos A. Andrade',
            cpf: '529.982.247-25',
            email: 'novo@exemplo.com',
            telefone: '11999990000',
            categoriaId: null,
            situacao: SituacaoAssociado::Suspenso->value,
            dependentes: [
                ['nome' => 'João Andrade', 'parentesco' => 'Filho'],
                ['nome' => 'Maria Andrade', 'parentesco' => 'Filha'],
            ],
        ));

        $associado = $this->repositorio->porId($id);
        self::assertNotNull($associado);
        self::assertSame('Carlos A. Andrade', $associado->nome());
        self::assertSame('novo@exemplo.com', $associado->email());
        self::assertSame(SituacaoAssociado::Suspenso, $associado->situacao());
        self::assertCount(2, $associado->dependentes());
        self::assertInstanceOf(AssociadoAtualizado::class, $capturado);
        self::assertSame([
            ['campo' => 'Nome', 'antes' => 'Carlos Andrade', 'depois' => 'Carlos A. Andrade'],
            ['campo' => 'E-mail', 'antes' => 'carlos@exemplo.com', 'depois' => 'novo@exemplo.com'],
            ['campo' => 'Telefone', 'antes' => null, 'depois' => '(11) 99999-0000'],
            ['campo' => 'Situação', 'antes' => 'Ativo', 'depois' => 'Suspenso'],
            ['campo' => 'Dependentes', 'antes' => 'João Andrade (Filho)', 'depois' => 'João Andrade (Filho), Maria Andrade (Filha)'],
        ], $capturado->fato()->mudancas);
    }

    public function testEditarMantemOProprioCpf(): void
    {
        $id = $this->cadastrarDemo();

        $this->editarAssociado->executar($id, new AtualizacaoAssociado(
            nome: 'Carlos Andrade',
            cpf: '529.982.247-25', // mesmo CPF: não pode acusar duplicidade
            email: null,
            telefone: null,
            categoriaId: null,
            situacao: SituacaoAssociado::Ativo->value,
        ));

        self::assertNotNull($this->repositorio->porId($id));
    }

    public function testEditarRecusaCpfDeOutroAssociado(): void
    {
        $primeiro = $this->cadastrarDemo();
        $segundo = $this->cadastrar->executar(new NovoAssociado(
            nome: 'Ana Souza',
            cpf: '168.995.350-09',
            email: null,
            telefone: null,
            categoriaId: null,
            consentimentoLgpd: true,
        ));

        $this->expectException(DomainException::class);
        $this->editarAssociado->executar($segundo, new AtualizacaoAssociado(
            nome: 'Ana Souza',
            cpf: '529.982.247-25', // CPF do primeiro
            email: null,
            telefone: null,
            categoriaId: null,
            situacao: SituacaoAssociado::Ativo->value,
        ));

        self::assertNotSame($primeiro, $segundo);
    }

    public function testEdicaoPreservaOConsentimentoLgpd(): void
    {
        $id = $this->cadastrarDemo();
        $antes = $this->repositorio->porId($id)?->consentimentoEm();
        self::assertNotNull($antes);

        $this->editarAssociado->executar($id, new AtualizacaoAssociado(
            nome: 'Carlos Andrade',
            cpf: '529.982.247-25',
            email: null,
            telefone: null,
            categoriaId: null,
            situacao: SituacaoAssociado::Ativo->value,
        ));

        self::assertEquals($antes, $this->repositorio->porId($id)?->consentimentoEm());
    }

    public function testExclusaoEhLogicaEEmiteEvento(): void
    {
        $id = $this->cadastrarDemo();

        $capturado = null;
        $this->eventos->listen(
            AssociadoExcluido::class,
            function (AssociadoExcluido $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $this->excluirAssociado->executar($id, 'Pediu desligamento por carta.');

        // Sai da leitura normal...
        self::assertNull($this->repositorio->porId($id));
        self::assertSame([], $this->repositorio->todos());
        // ...mas o CPF continua ocupado (dado preservado).
        self::assertTrue($this->repositorio->existeCpf('52998224725'));
        self::assertInstanceOf(AssociadoExcluido::class, $capturado);
    }

    public function testExcluirInexistenteLancaExcecao(): void
    {
        $this->expectException(DomainException::class);
        $this->excluirAssociado->executar(9999, 'Pediu desligamento por carta.');
    }
}
