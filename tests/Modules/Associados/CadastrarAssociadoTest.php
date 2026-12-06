<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Associados;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Application\CadastrarAssociado;
use Clube\Modules\Associados\Application\NovoAssociado;
use Clube\Modules\Associados\Domain\AssociadoCadastrado;
use Clube\Modules\Associados\Infrastructure\PdoAssociadoRepository;
use DomainException;
use PHPUnit\Framework\TestCase;

final class CadastrarAssociadoTest extends TestCase
{
    private PdoAssociadoRepository $repositorio;
    private EventDispatcher $eventos;
    private CadastrarAssociado $cadastrar;

    protected function setUp(): void
    {
        $raiz = dirname(__DIR__, 3);
        $config = new Config(['database' => ['dsn' => 'sqlite::memory:']], $raiz);
        $conexao = new Connection($config);
        (new Migrator($conexao, $raiz . '/database/migrations'))->run();

        $this->repositorio = new PdoAssociadoRepository($conexao);
        $this->eventos = new EventDispatcher();
        $this->cadastrar = new CadastrarAssociado($this->repositorio, $this->eventos);
    }

    public function testCadastraEPersisteComDependentesEEvento(): void
    {
        $capturado = null;
        $this->eventos->listen(
            AssociadoCadastrado::class,
            function (AssociadoCadastrado $e) use (&$capturado): void {
                $capturado = $e;
            }
        );

        $id = $this->cadastrar->executar(new NovoAssociado(
            nome: 'Carlos Andrade',
            cpf: '529.982.247-25',
            email: 'carlos@exemplo.com',
            telefone: null,
            categoriaId: null,
            dependentes: [['nome' => 'João Andrade', 'parentesco' => 'Filho']],
            consentimentoLgpd: true,
        ));

        self::assertGreaterThan(0, $id);

        $associado = $this->repositorio->porId($id);
        self::assertNotNull($associado);
        self::assertSame('Carlos Andrade', $associado->nome());
        self::assertCount(1, $associado->dependentes());
        self::assertNotNull($associado->consentimentoEm());
        self::assertInstanceOf(AssociadoCadastrado::class, $capturado);
    }

    public function testNaoPermiteCpfDuplicado(): void
    {
        $dados = new NovoAssociado('Primeiro', '529.982.247-25', null, null, null, consentimentoLgpd: true);
        $this->cadastrar->executar($dados);

        $this->expectException(DomainException::class);
        $this->cadastrar->executar(new NovoAssociado('Segundo', '529.982.247-25', null, null, null, consentimentoLgpd: true));
    }

    public function testExigeConsentimentoLgpd(): void
    {
        $this->expectException(DomainException::class);
        $this->cadastrar->executar(new NovoAssociado('Sem Consentimento', '529.982.247-25', null, null, null));
    }
}
