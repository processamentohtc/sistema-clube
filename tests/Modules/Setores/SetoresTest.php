<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Setores;

use Clube\Kernel\Http\HttpKernel;
use Clube\Modules\Setores\Domain\Setor;
use Clube\Modules\Setores\Domain\SetorRepository;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

final class SetoresTest extends SistemaCompletoTestCase
{
    private ContainerInterface $container;
    private SetorRepository $setores;

    protected function setUp(): void
    {
        parent::setUp();
        $this->container = $this->subir(self::modulos());
        $this->setores = $this->container->get(SetorRepository::class);
        $this->agirComo($this->container, 'admin@clube.test');
    }

    public function testComecaComOsSetoresDoClube(): void
    {
        $nomes = array_map(static fn (Setor $s): string => $s->nome(), $this->setores->procurar('', 1)->itens);

        self::assertSame(['Bar', 'Cozinha', 'Limpeza', 'Manutenção', 'Portaria', 'Quadras', 'Secretaria'], $nomes);
    }

    public function testCadastraProcuraAlteraEExclui(): void
    {
        self::assertSame([303, '/gestao/setores'], $this->enviar('/gestao/setores', ['nome' => 'Exemplo Ágil'])); // aceito
        $criado = $this->setores->procurar('exemplo agil', 1)->itens[0] ?? null; // acha sem acento
        self::assertNotNull($criado);
        self::assertStringContainsString('Exemplo Ágil', $this->abrir('/gestao/setores'));

        $endereco = '/gestao/setores/' . $criado->id();
        self::assertSame(303, $this->enviar($endereco, ['nome' => 'Exemplo Novo'])[0]);
        self::assertSame('Exemplo Novo', $this->setores->porId((int) $criado->id())?->nome());

        self::assertSame(303, $this->enviar($endereco . '/excluir')[0]);
        self::assertNull($this->setores->porId((int) $criado->id()));
        self::assertSame(404, $this->enviar($endereco, ['nome' => 'Voltei'])[0]);
        self::assertSame(303, $this->enviar('/gestao/setores', ['nome' => 'Exemplo Novo'])[0], 'O nome de um excluído fica livre.');
    }

    public function testNaoRepeteNome(): void
    {
        $this->enviar('/gestao/setores', ['nome' => 'Exemplo Ágil']);

        self::assertSame(200, $this->enviar('/gestao/setores', ['nome' => ' EXEMPLO AGIL '])[0], 'Volta ao formulário com o erro.');
        self::assertSame(1, $this->setores->procurar('exemplo', 1)->total);
    }

    public function testQuemNaoTemPermissaoNaoEntra(): void
    {
        $this->agirComo($this->container, 'carlos@clube.test');

        self::assertSame(403, $this->enviar('/gestao/setores', ['nome' => 'Invasão'])[0]);
        self::assertSame(0, $this->setores->procurar('invasao', 1)->total);
    }

    /**
     * @param array<string,string> $campos
     * @return array{int, string} status e destino
     */
    private function enviar(string $endereco, array $campos = []): array
    {
        $resposta = $this->container->get(HttpKernel::class)->handle(
            (new ServerRequest('POST', $endereco, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos)
        );

        return [$resposta->getStatusCode(), $resposta->getHeaderLine('Location')];
    }

    private function abrir(string $endereco): string
    {
        return (string) $this->container->get(HttpKernel::class)->handle(new ServerRequest('GET', $endereco))->getBody();
    }
}
