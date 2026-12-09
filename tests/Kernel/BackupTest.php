<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditStore;
use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Audit\ConferenciaDaTrilha;
use Clube\Kernel\Backup\Backup;
use Clube\Kernel\Backup\BackupIlegivel;
use Clube\Kernel\Backup\ChaveDeBackup;
use Clube\Kernel\Backup\EscritorDeBackup;
use Clube\Kernel\Backup\LeitorDeBackup;
use Clube\Kernel\Backup\PastaDeBackups;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Shared\Cpf;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Clube\Tests\BancoDeTeste;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Psr\Container\ContainerInterface;

/**
 * Um backup só vale se for restaurado. Aqui ele é, em bancos novos, e o resultado é comparado
 * linha a linha com o original.
 */
#[RequiresPhpExtension('sodium')]
final class BackupTest extends SistemaCompletoTestCase
{
    private const string CHAVE = 'a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1a1';

    private ContainerInterface $original;
    private string $pasta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pasta = sys_get_temp_dir() . '/clube-backup-' . bin2hex(random_bytes(4));
        $this->original = $this->subir(self::modulos());
        $this->original->get(AuditStore::class)->garantirEsquema();
        $this->original->get(AuditSubscriber::class)->subscribe($this->original->get(EventDispatcher::class));
        $this->original->get(AssociadoRepository::class)->salvar(new Associado(
            id: null,
            nome: "João D'Ávila \"Çã\" 🎾",
            cpf: new Cpf('168.995.350-09'),
        ));
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->pasta . '/*') ?: []);
        @rmdir($this->pasta);
        parent::tearDown();
    }

    public function testVoltaTudoIgualEmBancosNovos(): void
    {
        // A trilha tem um registro antes do backup, para a corrente também ser posta à prova.
        $this->original->get(Backup::class)->fazer($this->pasta);
        $arquivo = $this->fazer();
        $antes = $this->retrato($this->original);

        $novo = $this->vazio();
        $novo->get(Backup::class)->restaurar($arquivo);

        self::assertSame($antes, $this->retrato($novo));
        self::assertTrue($novo->get(ConferenciaDaTrilha::class)->conferir()->integra());

        // E continua servindo: o próximo cadastro não esbarra em um número já usado.
        $id = $novo->get(AssociadoRepository::class)->salvar(new Associado(id: null, nome: 'Nova Pessoa', cpf: new Cpf('111.444.777-35')));
        self::assertSame(3, $id);
    }

    public function testUmBancoPodeVirarOutro(): void
    {
        $arquivo = $this->fazer();
        $sqlite = $this->vazio(['dsn' => 'sqlite::memory:', 'user' => '', 'pass' => '']);
        $sqlite->get(Backup::class)->restaurar($arquivo);

        self::assertSame(
            $this->retrato($this->original)['operacional'],
            $this->retrato($sqlite)['operacional'],
        );
    }

    public function testNadaSeLeSemAChave(): void
    {
        $bytes = (string) file_get_contents($this->fazer());

        self::assertStringNotContainsString('Ávila', $bytes);
        self::assertStringNotContainsString('16899535009', $bytes);
        self::assertStringNotContainsString('associados', $bytes);
    }

    /**
     * @param \Closure(string): string $estragar
     */
    #[DataProvider('estragos')]
    public function testArquivoEstragadoNaoEAceitoNemMudaNada(\Closure $estragar, string $mensagem): void
    {
        $arquivo = $this->fazer();
        file_put_contents($arquivo, $estragar((string) file_get_contents($arquivo)));
        $novo = $this->vazio();

        try {
            $novo->get(Backup::class)->restaurar($arquivo);
            self::fail('Deveria recusar.');
        } catch (BackupIlegivel $e) {
            self::assertStringContainsString($mensagem, $e->getMessage());
        }
        self::assertFalse((new Esquema($novo->get(Connection::class)->db()))->existe('usuarios'));
    }

    /**
     * @return iterable<string, array{\Closure(string): string, string}>
     */
    public static function estragos(): iterable
    {
        yield 'um bit trocado no meio' => [static function (string $b): string {
            $meio = intdiv(strlen($b), 2);
            $b[$meio] = chr(ord($b[$meio]) ^ 1);

            return $b;
        }, 'foi alterado'];
        yield 'cópia interrompida' => [static fn (string $b): string => substr($b, 0, -10), 'incompleto'];
        yield 'só o começo' => [static fn (string $b): string => substr($b, 0, 20), 'incompleto'];
        yield 'outro tipo de arquivo' => [static fn (string $b): string => 'PK' . $b, 'não é um backup'];
        yield 'vazio' => [static fn (string $b): string => '', 'não é um backup'];
    }

    /**
     * O corte mais traiçoeiro: exatamente entre dois pedaços, cada um deles perfeito.
     */
    public function testArquivoGrandeVoltaInteiroEOCorteEntrePedacosEPercebido(): void
    {
        mkdir($this->pasta);
        $arquivo = $this->pasta . '/grande';
        $chave = new ChaveDeBackup(self::CHAVE);
        $escritor = new EscritorDeBackup($arquivo, $chave);
        $linhas = [];
        for ($i = 0; $i < 4000; $i++) {
            $linhas[] = [$i, bin2hex(random_bytes(50))]; // aleatório: não encolhe
            $escritor->linha($linhas[$i]);
        }
        $escritor->fechar();
        self::assertSame($linhas, iterator_to_array((new LeitorDeBackup($arquivo, $chave))->linhas(), false));

        $bytes = (string) file_get_contents($arquivo);
        $inicio = strlen(EscritorDeBackup::MARCA) + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES;
        $tamanho = unpack('N', substr($bytes, $inicio, 4));
        self::assertIsArray($tamanho);
        $primeiro = 4 + $tamanho[1];
        self::assertGreaterThan($inicio + 2 * $primeiro, strlen($bytes), 'Precisa ter mais de dois pedaços.');

        $estragados = [
            'sem os últimos pedaços' => substr($bytes, 0, $inicio + $primeiro),
            'dois pedaços trocados de lugar' => substr($bytes, 0, $inicio) . substr($bytes, $inicio + $primeiro, $primeiro)
                . substr($bytes, $inicio, $primeiro) . substr($bytes, $inicio + 2 * $primeiro),
        ];
        foreach ($estragados as $caso => $conteudo) {
            file_put_contents($arquivo, $conteudo);
            try {
                iterator_to_array((new LeitorDeBackup($arquivo, $chave))->linhas(), false);
                self::fail("Aceitou: {$caso}.");
            } catch (BackupIlegivel) {
            }
        }
    }

    public function testComAChaveErradaNaoAbre(): void
    {
        $arquivo = $this->fazer();

        $this->expectException(BackupIlegivel::class);
        $this->vazio(chave: str_repeat('b2', 32))->get(Backup::class)->restaurar($arquivo);
    }

    public function testNaoRestauraPorCimaDoQueEstaEmUso(): void
    {
        $arquivo = $this->fazer();

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Já há dados');
        $this->original->get(Backup::class)->restaurar($arquivo);
    }

    public function testBackupDeOutraVersaoERecusadoSemDeixarRestos(): void
    {
        $this->original->get(Connection::class)->db()->insert('migrations', ['arquivo' => '2099_01_01_000000_do_futuro.php', 'aplicada_em' => '2026-12-08 00:00:00']);
        $arquivo = $this->fazer();
        $novo = $this->vazio();

        try {
            $novo->get(Backup::class)->restaurar($arquivo);
            self::fail('Deveria recusar.');
        } catch (\DomainException $e) {
            self::assertStringContainsString('outra versão', $e->getMessage());
        }
        self::assertSame(0, (int) $novo->get(Connection::class)->db()->fetchOne('SELECT COUNT(*) FROM associados'));
        self::assertGreaterThan(0, (int) $novo->get(Connection::class)->db()->fetchOne('SELECT COUNT(*) FROM setores'), 'O banco novo continua como nasceu.');
    }

    public function testSemChaveNaoFaz(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->vazio(chave: '')->get(Backup::class)->fazer($this->pasta);
    }

    public function testGuardaSoOsMaisRecentesESoMexeNosNossos(): void
    {
        mkdir($this->pasta);
        foreach (['20261201-030000', '20261202-030000', '20261203-030000'] as $quando) {
            touch("{$this->pasta}/clube-{$quando}.backup");
        }
        touch($this->pasta . '/fotos-da-festa.zip');
        $pasta = new PastaDeBackups(new Config(['backup' => ['pasta' => $this->pasta, 'manter' => 2]], ''));

        self::assertSame('2026-12-03 03:00', $pasta->maisRecente()?->format('Y-m-d H:i'));
        $pasta->limpar();
        self::assertSame(
            ['clube-20261202-030000.backup', 'clube-20261203-030000.backup', 'fotos-da-festa.zip'],
            array_values(array_diff(scandir($this->pasta) ?: [], ['.', '..'])),
        );
    }

    private function fazer(): string
    {
        $arquivo = $this->original->get(Backup::class)->fazer($this->pasta . '/de-verdade');
        $perto = $this->pasta . '/' . basename($arquivo) . '.copia';
        rename($arquivo, $perto);
        rmdir($this->pasta . '/de-verdade');

        return $perto;
    }

    /**
     * @param array{dsn:string, user:string, pass:string}|null $banco
     */
    private function vazio(?array $banco = null, string $chave = self::CHAVE): ContainerInterface
    {
        return ContainerFactory::create(new Config([
            'app' => ['name' => 'Clube', 'env' => 'testing', 'debug' => false],
            'database' => $banco ?? BancoDeTeste::vazio(),
            'auditoria' => $banco ?? BancoDeTeste::vazio(),
            'backup' => ['chave' => $chave],
        ], dirname(__DIR__, 2)));
    }

    /**
     * Todas as linhas dos dois bancos, escritas de um jeito só.
     *
     * @return array<string, array<string, list<string>>>
     */
    private function retrato(ContainerInterface $c): array
    {
        $retrato = [];
        foreach (['operacional' => $c->get(Connection::class), 'auditoria' => $c->get(AuditConnection::class)] as $banco => $conexao) {
            $esquema = (new Esquema($conexao->db()))->tabelasEmOrdem();
            ksort($esquema);
            foreach ($esquema as $tabela => $dela) {
                $linhas = [];
                // Feito o backup, a trilha ganha o registro dele, que não pode estar dentro do arquivo.
                $onde = $tabela === 'registros_auditoria' ? ' WHERE numero = 1' : '';
                foreach ($tabela === 'trilha_estado' ? [] : $conexao->db()->fetchAllAssociative('SELECT * FROM ' . $tabela . $onde) as $linha) {
                    foreach ($dela['logicas'] as $logica) {
                        $linha[$logica] = (bool) $linha[$logica];
                    }
                    ksort($linha);
                    $linhas[] = (string) json_encode(array_map(static fn (mixed $v): mixed => is_int($v) ? (string) $v : $v, $linha), JSON_UNESCAPED_UNICODE);
                }
                sort($linhas);
                $retrato[$banco][$tabela] = $linhas;
            }
        }

        return $retrato;
    }
}
