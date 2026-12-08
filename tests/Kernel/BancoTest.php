<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Auth\SqlLimiteDeTentativas;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Console\DbRecriarCommand;
use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Database\Tabela;
use Clube\Kernel\Database\Transacao;
use Clube\Modules\Identidade\Infrastructure\SqlCredenciais;
use Clube\Tests\BancoDeTeste;
use Doctrine\DBAL\Connection as DbalConnection;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * O que o projeto espera de QUALQUER banco suportado (ADR 0007).
 */
final class BancoTest extends TestCase
{
    public function testABateriaUsaOBancoPedido(): void
    {
        $esperado = match (strtok((string) getenv('TEST_DB_DSN'), ':')) {
            'pgsql' => PostgreSQLPlatform::class,
            'mariadb' => MariaDBPlatform::class,
            default => SQLitePlatform::class,
        };

        self::assertInstanceOf($esperado, BancoDeTeste::conexao()->db()->getDatabasePlatform());
    }

    public function testRecriarSoFuncionaEmDesenvolvimento(): void
    {
        foreach (['production' => 1, 'testing' => 0] as $ambiente => $codigo) {
            $conexao = BancoDeTeste::conexao();
            $this->criarAssociado($conexao->db());
            $comando = new CommandTester(new DbRecriarCommand($conexao, new Config(['app' => ['env' => $ambiente]], '')));

            self::assertSame($codigo, $comando->execute([]));
            self::assertSame($codigo === 1, $conexao->db()->createSchemaManager()->tableExists('associados'));
        }
        BancoDeTeste::migrar($conexao); // depois de apagar, migra do zero
        self::assertSame(0, (int) $conexao->db()->fetchOne('SELECT COUNT(*) FROM associados'));
    }

    public function testMigrarDeNovoNaoFazNada(): void
    {
        $conexao = BancoDeTeste::conexao();
        BancoDeTeste::migrar($conexao);

        self::assertSame(1, (int) $conexao->db()->fetchOne("SELECT COUNT(*) FROM migrations WHERE arquivo = '0001_base.php'"));
    }

    /**
     * Quem já usava o sistema antes da E4 continua entrando com a mesma senha.
     */
    public function testSenhasExistentesViramCredenciais(): void
    {
        $conexao = new Connection(new Config(['database' => BancoDeTeste::vazio()], ''));
        $origem = dirname(__DIR__, 2) . '/database/migrations';
        $antes = sys_get_temp_dir() . '/clube-migrations-' . bin2hex(random_bytes(4));
        mkdir($antes);
        try {
            copy($origem . '/0001_base.php', $antes . '/0001_base.php');
            (new Migrator($conexao, [$antes]))->run();
        } finally {
            unlink($antes . '/0001_base.php');
            rmdir($antes);
        }
        $db = $conexao->db();
        $db->insert('usuarios', ['nome' => 'Ana', 'email' => 'ana@clube.test', 'senha_hash' => 'hash antigo', 'criado_em' => '2026-12-08 12:00:00']);
        $db->insert('papeis', ['nome' => 'Diretoria']);
        $db->insert('papel_usuario', ['papel_id' => 1, 'usuario_id' => 1]);

        BancoDeTeste::migrar($conexao);

        self::assertSame('hash antigo', (new SqlCredenciais($conexao))->segredo(1, 'senha'));
        self::assertArrayNotHasKey('senha_hash', (array) $db->fetchAssociative('SELECT * FROM usuarios'));
        self::assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) FROM papel_usuario'), 'Os papéis continuam ligados.');
    }

    public function testAlterarTabelaPreservaOsDadosEOQueDependeDela(): void
    {
        $conexao = BancoDeTeste::conexao();
        $db = $conexao->db();
        $associado = $this->criarAssociado($db);
        $db->insert('dependentes', ['associado_id' => $associado, 'nome' => 'Pedro']);

        $conexao->alterarEstrutura(static function (DbalConnection $db): void {
            $esquema = new Esquema($db);
            $esquema->alterar('associados', static function (Tabela $t): void {
                $t->texto('apelido', 50, padrao: '');
                $t->removerColuna('telefone');
                $t->indice('apelido');
            });
            $esquema->aplicar();
        });

        self::assertSame('Ana', $db->fetchOne('SELECT nome FROM associados WHERE id = ?', [$associado]));
        self::assertSame('', $db->fetchOne('SELECT apelido FROM associados WHERE id = ?', [$associado]));
        self::assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) FROM dependentes'));

        // As ligações continuam valendo depois da mudança.
        $db->delete('associados', ['id' => $associado]);
        self::assertSame(0, (int) $db->fetchOne('SELECT COUNT(*) FROM dependentes'));
        $this->expectException(ForeignKeyConstraintViolationException::class);
        $db->insert('dependentes', ['associado_id' => 999, 'nome' => 'Órfão']);
    }

    public function testValorUnicoNaoRepeteMasNuloPode(): void
    {
        $db = BancoDeTeste::conexao()->db();
        $evento = ['titulo' => 'Torneio', 'inicio_em' => '2099-01-01 09:00:00', 'criado_em' => '2026-12-08 12:00:00'];
        $db->insert('eventos', $evento);
        $db->insert('eventos', $evento);
        $db->insert('eventos', $evento + ['token_convite' => 'x']);

        $this->expectException(UniqueConstraintViolationException::class);
        $db->insert('eventos', $evento + ['token_convite' => 'x']);
    }

    public function testTextoDeQualquerIdiomaEInteiroGrandeVoltamIguais(): void
    {
        $db = BancoDeTeste::conexao()->db();
        $texto = "D'Ávila <3 王秀英 🎾 \"aspas\" \\barra";
        $db->insert('eventos', [
            'titulo' => $texto,
            'inicio_em' => '2099-01-01 09:00:00',
            'taxa_associado' => 99_999_999_999,
            'criado_em' => '2026-12-08 12:00:00',
        ]);

        $linha = $db->fetchAssociative('SELECT * FROM eventos WHERE titulo = ?', [$texto]);
        self::assertIsArray($linha);
        self::assertSame($texto, $linha['titulo']);
        self::assertSame(99_999_999_999, (int) $linha['taxa_associado']);
        self::assertSame('2099-01-01 09:00:00', $linha['inicio_em']);
        self::assertFalse($db->fetchOne('SELECT id FROM eventos WHERE id = ?', [PHP_INT_MAX]));
    }

    public function testCarimboIdaEVoltaEmUtc(): void
    {
        $noClube = new \DateTimeImmutable('2026-12-08 22:30:00', new \DateTimeZone('America/Sao_Paulo'));

        self::assertSame('2026-12-09 01:30:00', Carimbo::gravar($noClube));
        self::assertEquals($noClube, Carimbo::ler('2026-12-09 01:30:00'));
        self::assertNull(Carimbo::ler(null));
    }

    public function testTransacaoDesfazTudoSeAlgoFalha(): void
    {
        $conexao = BancoDeTeste::conexao();

        try {
            (new Transacao($conexao))->executar(function () use ($conexao): void {
                $this->criarAssociado($conexao->db());
                throw new \RuntimeException('falha no meio');
            });
        } catch (\RuntimeException $e) {
            self::assertSame('falha no meio', $e->getMessage());
        }

        self::assertSame(0, (int) $conexao->db()->fetchOne('SELECT COUNT(*) FROM associados'));
    }

    public function testLimiteDeTentativasContaCadaChaveSeparada(): void
    {
        $limite = new SqlLimiteDeTentativas(BancoDeTeste::conexao());

        self::assertSame(0, $limite->tentar('a', 'm1', 2, 60));
        self::assertSame(0, $limite->tentar('a', 'm2', 2, 60));
        self::assertGreaterThan(0, $limite->tentar('a', 'm3', 2, 60));
        self::assertSame(0, $limite->tentar('b', 'm4', 2, 60));
        $limite->desfazer('m1');
        self::assertSame(0, $limite->tentar('a', 'm5', 2, 60));
        $limite->limpar('a');
        self::assertSame(0, $limite->tentar('a', 'm6', 1, 60));
    }

    public function testBancoAnteriorAE3EReconhecido(): void
    {
        $conexao = new Connection(new Config(['database' => BancoDeTeste::vazio()], dirname(__DIR__, 2)));
        $esquema = new Esquema($conexao->db());
        $esquema->criar('migrations', static function (Tabela $t): void {
            $t->texto('arquivo', 190);
            $t->chavePrimaria('arquivo');
        });
        $esquema->aplicar();
        $conexao->db()->insert('migrations', ['arquivo' => '0001_auth_rbac.sql']);

        $this->expectExceptionMessage('composer recriar');
        BancoDeTeste::migrar($conexao);
    }

    public function testBancoNaoSuportadoExplicaOProblema(): void
    {
        $conexao = new Connection(new Config(['database' => ['dsn' => 'mysql:host=x;dbname=y']], ''));

        $this->expectExceptionMessage('Use sqlite:, pgsql: ou mariadb:');
        $conexao->db();
    }

    private function criarAssociado(DbalConnection $db): int
    {
        $db->insert('associados', ['nome' => 'Ana', 'cpf' => '16899535009', 'criado_em' => '2026-12-08 12:00:00']);

        return (int) $db->lastInsertId();
    }
}
