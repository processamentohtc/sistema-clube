<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use Clube\Kernel\Database\Connection;
use Clube\Kernel\Http\RouteCollector;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Percorre TODAS as rotas registradas. Uma rota nova entra aqui sozinha.
 */
final class RotasTest extends SistemaCompletoTestCase
{
    /** Rotas de máquina, que se protegem por outro meio (ADR 0005). Acrescentar exige justificar lá. */
    private const array ORIGEM_EXTERNA = ['POST /pagamentos/aviso'];

    public function testRotaInternaSempreExigePermissaoCadastrada(): void
    {
        $container = $this->subir(self::modulos());
        $cadastradas = $container->get(Connection::class)->pdo()
            ->query('SELECT nome FROM permissoes')->fetchAll(\PDO::FETCH_COLUMN);

        $problemas = [];
        foreach ($container->get(RouteCollector::class)->all() as $rota) {
            $opts = $rota['opts'];
            if (($opts['public'] ?? false) === true || ($opts['area'] ?? '') === 'portal') {
                continue;
            }
            if (!in_array($opts['permission'] ?? null, $cadastradas, true)) {
                $problemas[] = $rota['method'] . ' ' . $rota['path'];
            }
        }

        self::assertSame([], $problemas, "Declare ['permission' => 'modulo.acao'] e cadastre-a no Seeder.");
    }

    public function testDispensaDaVerificacaoDeOrigemEUmaListaFechada(): void
    {
        $dispensadas = [];
        foreach ($this->subir(self::modulos())->get(RouteCollector::class)->all() as $rota) {
            if (($rota['opts']['origem_externa'] ?? false) === true) {
                $dispensadas[] = $rota['method'] . ' ' . $rota['path'];
            }
        }

        self::assertSame(self::ORIGEM_EXTERNA, $dispensadas, 'Ver ADR 0005 antes de dispensar a verificação de origem.');
    }

    public function testAbrirUmaTelaNuncaFalhaNemAlteraDados(): void
    {
        $container = $this->subir(self::modulos());
        $pdo = $container->get(Connection::class)->pdo();
        $contar = static fn (): int => (int) $pdo->query('SELECT total_changes()')->fetchColumn();

        $problemas = [];
        $abertas = 0;
        foreach ($this->visitar($container, $contar) as $visita) {
            if ($visita['status'] >= 500) {
                $problemas[] = "{$visita['rota']} falhou (status {$visita['status']})";
            }
            if ($visita['alterou']) {
                $problemas[] = "{$visita['rota']} alterou dados em um GET";
            }
            $abertas += $visita['status'] === 200 ? 1 : 0;
        }

        self::assertSame([], $problemas, 'GET só lê: a proteção contra CSRF não age nele (ADR 0005).');
        self::assertGreaterThan(20, $abertas, 'O percurso deveria abrir de fato as telas, não só receber recusas.');
    }

    /**
     * @param class-string $desligado
     */
    #[DataProvider('cadaModulo')]
    public function testDesligarUmModuloNaoQuebraOsOutros(string $desligado): void
    {
        $container = $this->subir(array_values(array_diff(self::modulos(), [$desligado])));

        $falhas = [];
        foreach ($this->visitar($container) as $visita) {
            if ($visita['status'] >= 500) {
                $falhas[] = $visita['rota'];
            }
        }

        self::assertSame([], $falhas, "Estas telas dependem de {$desligado} estar ligado.");
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function cadaModulo(): iterable
    {
        foreach (self::modulos() as $modulo) {
            yield $modulo => [$modulo];
        }
    }
}
