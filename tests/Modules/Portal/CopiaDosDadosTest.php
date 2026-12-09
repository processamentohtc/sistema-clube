<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Portal;

use Clube\Kernel\Http\HttpKernel;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * A cópia a que o associado tem direito (LGPD) traz tudo o que o sistema guarda sobre ele, e só dele.
 */
final class CopiaDosDadosTest extends SistemaCompletoTestCase
{
    public function testTrazCadastroInscricoesMensalidadesEAcesso(): void
    {
        $c = $this->subir(self::modulos()); // há uma inscrição de convidado, que não pode aparecer
        $this->agirComo($c, 'carlos@clube.test');
        $this->pedir($c, 'POST', '/portal/eventos/1/inscrever');

        $portal = $this->copia($c, '/portal/meus-dados.json');
        self::assertSame('Carlos Andrade', $portal['nome']);
        self::assertSame('carlos@clube.test', $portal['acesso_ao_portal']['email_para_entrar']);
        self::assertSame('Em dia', $portal['mensalidades']['situacao']);
        self::assertCount(1, $portal['inscricoes']);
        self::assertSame(['Torneio de Verão', 'R$ 50,00'], [$portal['inscricoes'][0]['evento'], $portal['inscricoes'][0]['taxa']]);
        self::assertStringNotContainsString('Roberto', (string) json_encode($portal));

        $this->agirComo($c, 'admin@clube.test');
        $equipe = $this->copia($c, '/associados/1/exportar');
        foreach (['inscricoes', 'mensalidades', 'acesso_ao_portal'] as $parte) {
            self::assertSame($portal[$parte], $equipe[$parte]);
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function copia(ContainerInterface $c, string $endereco): array
    {
        /** @var array<string,mixed> $dados */
        $dados = json_decode($this->pedir($c, 'GET', $endereco), true, 16, JSON_THROW_ON_ERROR);

        return $dados;
    }

    private function pedir(ContainerInterface $c, string $metodo, string $endereco): string
    {
        return (string) $c->get(HttpKernel::class)->handle(new ServerRequest($metodo, $endereco, ['Sec-Fetch-Site' => 'same-origin']))->getBody();
    }
}
