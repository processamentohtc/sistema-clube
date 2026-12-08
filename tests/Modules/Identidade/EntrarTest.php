<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Audit\AuditContext;
use Clube\Kernel\Auth\PdoLimiteDeTentativas;
use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Events\DomainEvent;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Application\Entrar;
use Clube\Modules\Identidade\Application\ResultadoDaEntrada;
use PHPUnit\Framework\TestCase;

final class EntrarTest extends TestCase
{
    private Connection $conexao;
    private AuditContext $contexto;
    private Entrar $entrar;
    private int $agora = 1_800_000_000;

    /** @var list<string> */
    private array $trilha = [];

    protected function setUp(): void
    {
        $_SESSION = [];
        $raiz = dirname(__DIR__, 3);
        $config = new Config([
            'database' => ['dsn' => 'sqlite::memory:'],
            'autenticacao' => ['tentativas' => ['por_conta' => 3, 'por_endereco' => 6, 'janela_segundos' => 900]],
        ], $raiz);
        $this->conexao = new Connection($config);
        (new Migrator($this->conexao, $raiz . '/database/migrations'))->run();

        $inserir = $this->conexao->pdo()->prepare('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?, ?, ?)');
        $inserir->execute(['Ana Souza', 'ana@clube.test', password_hash('certa', PASSWORD_BCRYPT, ['cost' => 4])]);
        $inserir->execute(['Beto Lima', 'beto@clube.test', password_hash('certa', PASSWORD_BCRYPT, ['cost' => 4])]);

        $events = new EventDispatcher();
        $events->listen(DomainEvent::class, function (DomainEvent $e): void {
            $this->trilha[] = $e->descricaoAuditoria();
        });
        $this->contexto = new AuditContext();
        $this->entrar = new Entrar(
            new SessionAuth($this->conexao),
            new PdoLimiteDeTentativas($this->conexao, fn (): int => $this->agora),
            $this->contexto,
            $events,
            $config,
        );
        $this->vindoDe('203.0.113.1');
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    private function vindoDe(string $ip): void
    {
        $this->contexto->definir('anônimo', null, $ip, 'teste');
    }

    private function errar(string $email, int $vezes): ResultadoDaEntrada
    {
        $resultado = ResultadoDaEntrada::recusada();
        for ($i = 0; $i < $vezes; $i++) {
            $resultado = $this->entrar->executar($email, 'errada');
        }

        return $resultado;
    }

    public function testEntraERegistraNaTrilha(): void
    {
        self::assertTrue($this->entrar->executar('ana@clube.test', 'certa')->aceita);
        self::assertSame(1, $_SESSION['user_id']);
        self::assertSame(['Ana Souza entrou no sistema.'], $this->trilha);
    }

    public function testRecusaNaoGuardaOQueFoiDigitado(): void
    {
        $this->errar('ana@clube.test', 1);
        $this->errar('minha-senha-secreta', 1);

        self::assertSame([
            'Tentativa de entrar na conta de Ana Souza foi recusada.',
            'Tentativa de entrar em uma conta não reconhecida foi recusada.',
        ], $this->trilha);
    }

    public function testExcessoBloqueiaMesmoComASenhaCertaEDepoisLibera(): void
    {
        self::assertSame(0, $this->errar('ana@clube.test', 3)->aguardarSegundos);

        $bloqueada = $this->entrar->executar('ana@clube.test', 'certa');
        self::assertFalse($bloqueada->aceita);
        self::assertSame(900, $bloqueada->aguardarSegundos);

        // Insistir durante o bloqueio não o prolonga.
        $this->agora += 600;
        self::assertSame(300, $this->errar('ANA@clube.test', 5)->aguardarSegundos);

        $this->agora += 300;
        self::assertTrue($this->entrar->executar('ana@clube.test', 'certa')->aceita);
    }

    public function testEstranhoNaoBloqueiaAContaDeOutraPessoa(): void
    {
        $this->vindoDe('198.51.100.66');
        self::assertGreaterThan(0, $this->errar('ana@clube.test', 4)->aguardarSegundos);

        $this->vindoDe('203.0.113.1');
        self::assertTrue($this->entrar->executar('ana@clube.test', 'certa')->aceita);
    }

    public function testVariasContasDoMesmoEnderecoTambemTemLimite(): void
    {
        for ($i = 0; $i < 6; $i++) {
            self::assertSame(0, $this->errar("pessoa{$i}@clube.test", 1)->aguardarSegundos);
        }

        self::assertGreaterThan(0, $this->errar('outra@clube.test', 1)->aguardarSegundos);
    }

    public function testQuemAcertaNaoGastaOLimiteDaRede(): void
    {
        for ($i = 0; $i < 20; $i++) {
            self::assertTrue($this->entrar->executar('beto@clube.test', 'certa')->aceita);
        }
    }

    public function testAcertarZeraOsErrosDaConta(): void
    {
        $this->errar('ana@clube.test', 2);
        $this->entrar->executar('ana@clube.test', 'certa');

        self::assertSame(0, $this->errar('ana@clube.test', 3)->aguardarSegundos);
    }

    public function testCamposVaziosOuGigantesNaoChegamAoBanco(): void
    {
        foreach ([['', ''], ['ana@clube.test', ''], ['ana@clube.test', str_repeat('x', 5000)]] as [$email, $senha]) {
            self::assertFalse($this->entrar->executar($email, $senha)->aceita);
        }

        self::assertSame(0, (int) $this->conexao->pdo()->query('SELECT COUNT(*) FROM tentativas')->fetchColumn());
    }

    public function testNaoGuardaEmailNemIp(): void
    {
        $this->errar('ana@clube.test', 1);

        $linhas = json_encode($this->conexao->pdo()->query('SELECT * FROM tentativas')->fetchAll());
        self::assertStringNotContainsString('ana@', (string) $linhas);
        self::assertStringNotContainsString('203.0.113.1', (string) $linhas);
    }
}
