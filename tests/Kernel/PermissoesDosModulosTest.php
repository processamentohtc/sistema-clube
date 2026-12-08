<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Seeder;
use Clube\Kernel\Rbac\PermissoesDosModulos;
use Clube\Tests\BancoDeTeste;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

final class PermissoesDosModulosTest extends TestCase
{
    public function testCriaUmaVezENaoDesfazADecisaoDoClube(): void
    {
        $container = $this->container('production'); // em produção também: não depende da demonstração
        $db = $container->get(Connection::class)->db();
        $permissoes = $container->get(PermissoesDosModulos::class);

        self::assertContains('eventos.excluir', $permissoes->sincronizar());
        self::assertSame(['Secretaria'], $this->quemTem($container, 'eventos.excluir'));
        self::assertSame([], $this->quemTem($container, 'setores.editar'), 'Privado por padrão.');

        // O clube tira a permissão da Secretaria; atualizar o sistema não a devolve.
        $db->executeStatement('DELETE FROM permissao_papel WHERE permissao_id = (SELECT id FROM permissoes WHERE nome = ?)', ['eventos.excluir']);
        self::assertSame([], $permissoes->sincronizar());
        self::assertSame([], $this->quemTem($container, 'eventos.excluir'));
    }

    public function testDadosDeDemonstracaoNuncaEntramEmProducao(): void
    {
        $container = $this->container('production');

        try {
            $container->get(Seeder::class)->run();
            self::fail('Deveria recusar.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('Recusado', $e->getMessage());
            self::assertSame(0, (int) $container->get(Connection::class)->db()->fetchOne('SELECT COUNT(*) FROM usuarios'));
        }
    }

    private function container(string $ambiente): ContainerInterface
    {
        $container = ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'env' => $ambiente],
            'database' => BancoDeTeste::vazio(),
        ], dirname(__DIR__, 2)));
        BancoDeTeste::migrar($container->get(Connection::class));

        return $container;
    }

    /**
     * @return list<string>
     */
    private function quemTem(ContainerInterface $container, string $permissao): array
    {
        return array_map('strval', $container->get(Connection::class)->db()->fetchFirstColumn(
            'SELECT pa.nome FROM papeis pa JOIN permissao_papel pp ON pp.papel_id = pa.id
               JOIN permissoes pe ON pe.id = pp.permissao_id WHERE pe.nome = ?',
            [$permissao],
        ));
    }
}
