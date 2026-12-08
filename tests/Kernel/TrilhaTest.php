<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Audit\AccessOccurred;
use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditStore;
use Clube\Kernel\Audit\ConferenciaDaTrilha;
use Clube\Kernel\Audit\Corrente;
use Clube\Kernel\Audit\GuardaDaTrilha;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migrator;
use Clube\Tests\BancoDeTeste;
use Clube\Tests\RelogioDeTeste;
use Doctrine\DBAL\Connection as DbalConnection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;

/**
 * A corrente da auditoria denuncia qualquer mudança feita fora do sistema (ADR 0015).
 */
final class TrilhaTest extends TestCase
{
    private ContainerInterface $c;
    private RelogioDeTeste $relogio;

    protected function setUp(): void
    {
        $this->subir(BancoDeTeste::vazio());
    }

    public function testCorrenteInteiraConfere(): void
    {
        $this->gravar(3);
        $resultado = $this->c->get(ConferenciaDaTrilha::class)->conferir();

        self::assertTrue($resultado->integra(), (string) $resultado->problema);
        self::assertSame([3, 3], [$resultado->conferidos, $resultado->ateNumero]);
    }

    public function testTextoDificilContinuaConferindoDepoisDePassarPeloBanco(): void
    {
        $dificil = "Ação \"de\" D'Ávila 🎾 \\ / \u{202E}x  " . str_repeat('ã', 300);
        $this->c->get(AuditStore::class)->registrarAcesso(new AccessOccurred('GET', '/' . $dificil, 403, $dificil, '::1', $dificil, 7, $dificil, $dificil, $dificil));

        $resultado = $this->c->get(ConferenciaDaTrilha::class)->conferir();
        self::assertSame([true, 1], [$resultado->integra(), $resultado->conferidos]);
    }

    /**
     * @param \Closure(DbalConnection): mixed $adulterar
     */
    #[DataProvider('adulteracoes')]
    public function testAdulteracaoEDenunciada(\Closure $adulterar, string $problema): void
    {
        $this->gravar(5);
        $adulterar($this->db());
        $resultado = $this->c->get(ConferenciaDaTrilha::class)->conferir();

        self::assertFalse($resultado->integra());
        self::assertStringContainsString($problema, (string) $resultado->problema);
    }

    /**
     * @return iterable<string, array{\Closure(DbalConnection): mixed, string}>
     */
    public static function adulteracoes(): iterable
    {
        yield 'trocar a frase' => [static fn (DbalConnection $db) => $db->update('registros_auditoria', ['descricao' => 'Nada de mais.'], ['numero' => 3]), 'número 3'];
        yield 'trocar quem fez' => [static fn (DbalConnection $db) => $db->update('registros_auditoria', ['usuario' => 'Outra pessoa'], ['numero' => 2]), 'número 2'];
        yield 'mudar a hora' => [static fn (DbalConnection $db) => $db->update('registros_auditoria', ['ocorrido_em' => '2020-01-01T00:00:00+00:00'], ['numero' => 4]), 'número 4'];
        yield 'tirar o destaque de sensível' => [static fn (DbalConnection $db) => $db->executeStatement('UPDATE registros_auditoria SET sensivel = FALSE WHERE numero = 1'), 'número 1'];
        yield 'esconder da busca' => [static fn (DbalConnection $db) => $db->update('registros_auditoria', ['busca' => ''], ['numero' => 5]), 'número 5'];
        yield 'apagar do meio' => [static fn (DbalConnection $db) => $db->delete('registros_auditoria', ['numero' => 3]), 'Falta o registro número 3'];
        yield 'apagar o primeiro' => [static fn (DbalConnection $db) => $db->delete('registros_auditoria', ['numero' => 1]), 'Falta o registro número 1'];
        yield 'apagar o último' => [static fn (DbalConnection $db) => $db->delete('registros_auditoria', ['numero' => 5]), 'Faltam registros depois do número 4'];
        yield 'apagar o último e ajustar o contador' => [static function (DbalConnection $db): void {
            $db->delete('registros_auditoria', ['numero' => 5]);
            $db->update('trilha_estado', ['numero' => 4], ['id' => 1]);
        }, 'O fim da trilha não confere'];
        yield 'alterar e refazer o resumo do registro' => [static function (DbalConnection $db): void {
            $linha = $db->fetchAssociative('SELECT * FROM registros_auditoria WHERE numero = 3');
            self::assertIsArray($linha);
            $linha['usuario'] = 'Outra pessoa';
            $anterior = (string) $db->fetchOne('SELECT resumo FROM registros_auditoria WHERE numero = 2');
            $db->update('registros_auditoria', ['usuario' => $linha['usuario'], 'resumo' => Corrente::resumo($anterior, $linha)], ['numero' => 3]);
        }, 'número 4'];
        $falso = ['ocorrido_em' => '2026-12-08T12:00:00+00:00', 'tipo' => 'dominio', 'usuario' => 'Ana', 'descricao' => 'Nunca aconteceu.'];
        yield 'incluir um sem número' => [static fn (DbalConnection $db) => $db->insert('registros_auditoria', $falso), 'fora do sistema'];
        yield 'incluir um depois do fim' => [static fn (DbalConnection $db) => $db->insert('registros_auditoria', $falso + ['numero' => 99]), 'fora do sistema'];
        yield 'incluir um antes do começo' => [static fn (DbalConnection $db) => $db->insert('registros_auditoria', $falso + ['numero' => 0]), 'fora do sistema'];
        yield 'apagar o controle' => [static fn (DbalConnection $db) => $db->delete('trilha_estado', ['id' => 1]), 'controle da trilha foi apagado'];
    }

    /**
     * Quatro processos de verdade, no mesmo banco: nenhum registro perdido, repetido ou solto.
     */
    public function testGravacoesSimultaneasNaoQuebramACorrente(): void
    {
        $banco = BancoDeTeste::vazio();
        $arquivo = null;
        if ($banco['dsn'] === 'sqlite::memory:') { // memória não se divide entre processos
            $arquivo = sys_get_temp_dir() . '/clube-trilha-' . bin2hex(random_bytes(4)) . '.sqlite';
            $banco['dsn'] = 'sqlite:' . $arquivo;
        }
        $this->subir($banco);
        $this->c->get(AuditStore::class)->garantirEsquema();

        $processos = [];
        foreach (['a', 'b', 'c', 'd'] as $nome) {
            $processo = proc_open(
                [PHP_BINARY, __DIR__ . '/apoio/gravar_na_trilha.php', $nome, '25'],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $saidas,
                null,
                ['TRILHA_BANCO' => json_encode($banco, JSON_THROW_ON_ERROR)] + getenv(),
            );
            self::assertIsResource($processo);
            $processos[] = [$processo, $saidas];
        }
        foreach ($processos as [$processo, $saidas]) {
            $erros = stream_get_contents($saidas[1]) . stream_get_contents($saidas[2]);
            self::assertSame(0, proc_close($processo), $erros);
        }

        $resultado = $this->c->get(ConferenciaDaTrilha::class)->conferir();
        self::assertSame([null, 100], [$resultado->problema, $resultado->conferidos]);
        self::assertSame(100, (int) $this->db()->fetchOne('SELECT COUNT(DISTINCT usuario) FROM registros_auditoria'));

        if ($arquivo !== null) {
            $this->db()->close();
            unset($this->c);
            gc_collect_cycles();
            @unlink($arquivo);
        }
    }

    public function testDescartaSoOQuePassouDoPrazoEACorrenteContinua(): void
    {
        $this->gravar(3); // 08/12/2026
        $this->relogio->avancar(4 * 365 * 86400);
        $this->gravar(2);
        $guarda = $this->c->get(GuardaDaTrilha::class);
        self::assertSame(0, $guarda->descartarVencidos(), 'Com 4 anos, nada venceu.');

        $this->relogio->avancar(366 * 86400 + 86400);
        self::assertSame(3, $guarda->descartarVencidos());
        self::assertSame(['4', '5'], array_map('strval', $this->db()->fetchFirstColumn('SELECT numero FROM registros_auditoria ORDER BY numero')));

        $this->gravar(1);
        $resultado = $this->c->get(ConferenciaDaTrilha::class)->conferir();
        self::assertSame([null, 3], [$resultado->problema, $resultado->conferidos]);

        // E a adulteração do que ficou continua sendo vista.
        $this->db()->update('registros_auditoria', ['usuario' => 'x'], ['numero' => 4]);
        self::assertFalse($this->c->get(ConferenciaDaTrilha::class)->conferir()->integra());
    }

    public function testNaoDescartaUmaTrilhaAdulterada(): void
    {
        $this->gravar(3);
        $this->db()->update('registros_auditoria', ['usuario' => 'x'], ['numero' => 2]);
        $this->relogio->avancar(10 * 365 * 86400);

        try {
            $this->c->get(GuardaDaTrilha::class)->descartarVencidos();
            self::fail('Deveria recusar.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('nada foi descartado', $e->getMessage());
            self::assertSame(3, (int) $this->db()->fetchOne('SELECT COUNT(*) FROM registros_auditoria'));
        }
    }

    /**
     * Um banco de antes da E5.4 é atualizado na primeira gravação, e os registros dele entram na corrente.
     */
    public function testBancoAntigoEAtualizadoSozinho(): void
    {
        $antiga = sys_get_temp_dir() . '/clube-trilha-antiga-' . bin2hex(random_bytes(4));
        mkdir($antiga);
        copy(dirname(__DIR__, 2) . '/src/Kernel/Audit/migrations/0001_trilha.php', $antiga . '/0001_trilha.php');
        try {
            (new Migrator($this->c->get(AuditConnection::class), [$antiga]))->run();
        } finally {
            unlink($antiga . '/0001_trilha.php');
            rmdir($antiga);
        }
        $this->db()->insert('registros_auditoria', [
            'ocorrido_em' => '2026-12-01T10:00:00+00:00', 'tipo' => 'dominio', 'usuario' => 'João', 'descricao' => 'Algo aconteceu.',
        ]);
        // Antes da E5.4 não havia controle de versões neste banco.
        $esquema = new Esquema($this->db());
        $esquema->remover('migrations');
        $esquema->aplicar();

        $this->gravar(2);

        self::assertSame(3, (int) $this->db()->fetchOne('SELECT COUNT(*) FROM registros_auditoria'));
        self::assertSame('joao algo aconteceu.', $this->db()->fetchOne('SELECT busca FROM registros_auditoria WHERE numero = 1'));
        self::assertSame(3, $this->c->get(ConferenciaDaTrilha::class)->conferir()->conferidos);
    }

    /**
     * @param array{dsn:string, user:string, pass:string} $banco
     */
    private function subir(array $banco): void
    {
        $this->relogio = new RelogioDeTeste('2026-12-08 12:00:00');
        $this->c = ContainerFactory::create(new Config(['auditoria' => $banco + ['guarda_anos' => 5]], dirname(__DIR__, 2)));
        self::assertInstanceOf(\DI\Container::class, $this->c);
        $this->c->set(ClockInterface::class, $this->relogio);
    }

    private function gravar(int $quantos): void
    {
        for ($i = 0; $i < $quantos; $i++) {
            $this->c->get(AuditStore::class)->registrarAcesso(new AccessOccurred('GET', '/x', 403, 'Ana', '127.0.0.1', 'teste'));
        }
    }

    private function db(): DbalConnection
    {
        return $this->c->get(AuditConnection::class)->db();
    }
}
