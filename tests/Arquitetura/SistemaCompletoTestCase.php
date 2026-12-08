<?php

declare(strict_types=1);

namespace Clube\Tests\Arquitetura;

use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Auth\TokenAuth;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Container\ContainerFactory;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Seeder;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Module\ModuleManager;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Shared\Dinheiro;
use Clube\Tests\BancoDeTeste;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * Sobe o sistema inteiro com os dados do seed, em um banco temporário, para os
 * testes que percorrem todas as rotas.
 */
abstract class SistemaCompletoTestCase extends TestCase
{
    protected const string TOKEN_CONVITE = 'cvt_00000000000000000000000000000001';
    protected const string CODIGO_INSCRICAO = 'ins_00000000000000000000000000000001';

    private string $referencia = '';

    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    /**
     * @return list<class-string>
     */
    protected static function modulos(): array
    {
        return (require CodigoFonte::raiz() . '/config/app.php')['modules'];
    }

    /**
     * @param list<class-string> $modulos
     */
    protected function subir(array $modulos): ContainerInterface
    {
        $container = ContainerFactory::create(self::configuracao());
        $conexao = $container->get(Connection::class);
        BancoDeTeste::migrar($conexao);
        (new Seeder(
            $conexao,
            $container->get(TokenAuth::class),
            opcoesDaSenha: ['memory_cost' => 8, 'time_cost' => 1],
        ))->run();

        foreach ($modulos as $modulo) {
            $container->get(ModuleManager::class)->register($modulo);
        }

        $container->get(EventoRepository::class)->definirTokenConvite(1, self::TOKEN_CONVITE);
        $inscricaoId = $container->get(InscricaoRepository::class)->salvar(new Inscricao(
            id: null,
            eventoId: 1,
            associadoId: null,
            valor: new Dinheiro(8000),
            situacao: SituacaoInscricao::Pendente,
            convidado: new DadosConvidado('Roberto Lima'),
            codigo: self::CODIGO_INSCRICAO,
        ));
        $this->referencia = $container->get(PagamentoRepository::class)
            ->abrir(Pagamento::novo($inscricaoId, new Dinheiro(8000), 'simulado'))->referencia;

        return $container;
    }

    /**
     * Passa a agir como esta conta do seed; nulo é visitante sem login.
     */
    protected function agirComo(ContainerInterface $container, ?string $email): void
    {
        $_SESSION = [];
        if ($email !== null) {
            $id = $container->get(Connection::class)->db()->fetchOne('SELECT id FROM usuarios WHERE email = ?', [$email]);
            self::assertNotFalse($id, "Conta {$email} não existe no seed.");
            $container->get(SessionAuth::class)->abrir((int) $id);
        }
    }

    /**
     * Abre cada rota GET como visitante, administrador e associado.
     *
     * @param (\Closure(): string)|null $retratar
     * @return iterable<array{rota:string, status:int, corpo:string, alterou:bool}>
     */
    protected function visitar(ContainerInterface $container, ?\Closure $retratar = null): iterable
    {
        foreach ($container->get(RouteCollector::class)->all() as $rota) {
            if ($rota['method'] !== 'GET') {
                continue;
            }
            foreach ([null, 'admin@clube.test', 'carlos@clube.test'] as $conta) {
                $this->agirComo($container, $conta);
                $antes = $retratar !== null ? $retratar() : '';
                $resposta = $container->get(HttpKernel::class)
                    ->handle(new ServerRequest('GET', $this->preencher($rota['path'])));

                yield [
                    'rota' => 'GET ' . $rota['path'],
                    'status' => $resposta->getStatusCode(),
                    'corpo' => (string) $resposta->getBody(),
                    'alterou' => $retratar !== null && $retratar() !== $antes,
                ];
            }
        }
    }

    /**
     * Troca os parâmetros do caminho por exemplos que existem no banco do teste.
     */
    protected function preencher(string $caminho): string
    {
        return (string) preg_replace_callback('#\{(\w+)(?::[^{}]+)?\}#', fn (array $m): string => match ($m[1]) {
            'id' => '1',
            'nome' => 'Maria',
            'token' => self::TOKEN_CONVITE,
            'codigo' => self::CODIGO_INSCRICAO,
            'referencia' => $this->referencia,
            default => self::fail("Parâmetro de rota novo: {$m[1]}. Acrescente um exemplo válido em preencher()."),
        }, $caminho);
    }

    private static function configuracao(): Config
    {
        return new Config([
            'app' => ['name' => 'Clube', 'env' => 'testing', 'debug' => false],
            'database' => BancoDeTeste::vazio(),
            'auditoria' => BancoDeTeste::vazio(),
            'pagamentos' => ['provedor' => 'simulado', 'segredo' => 'segredo-de-teste'],
            'autenticacao' => ['tentativas' => ['por_conta' => 2, 'por_endereco' => 3]]
                + require CodigoFonte::raiz() . '/config/autenticacao.php',
            'seguranca' => ['inscricoes_publicas' => ['limite' => 1000]],
        ], CodigoFonte::raiz());
    }
}
