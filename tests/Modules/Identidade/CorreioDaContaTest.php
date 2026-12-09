<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditSubscriber;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\HttpKernel;
use Clube\Kernel\Tarefas\Trabalhador;
use Clube\Tests\Arquitetura\SistemaCompletoTestCase;
use Clube\Tests\RelogioDeTeste;
use Nyholm\Psr7\ServerRequest;
use Psr\Container\ContainerInterface;

/**
 * "Esqueci minha senha", o link por e-mail e os avisos à dona da conta.
 */
final class CorreioDaContaTest extends SistemaCompletoTestCase
{
    private ContainerInterface $c;
    private RelogioDeTeste $relogio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->relogio = new RelogioDeTeste((new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'));
        $this->c = $this->subir(self::modulos(), $this->relogio);
        $this->c->get(AuditSubscriber::class)->subscribe($this->c->get(EventDispatcher::class));
    }

    public function testQuemEsqueceuRecebeOLinkECriaOutraSenha(): void
    {
        self::assertStringContainsString('href="/esqueci"', $this->pedir('GET', '/entrar')[1]);
        self::assertSame([303, '/esqueci/enviado'], $this->esqueci(' Carlos@Clube.test '));
        self::assertStringNotContainsString('https://clube.teste/senha/', (string) json_encode($this->fila()), 'O link não passa pela fila.');

        $link = $this->link($this->rodar());
        self::assertSame(200, $this->pedir('GET', $link)[0]);
        self::assertSame('/senha-criada', $this->pedir('POST', $link, ['senha_nova' => 'saque e voleio', 'senha_repetida' => 'saque e voleio'])[2]);
        self::assertStringContainsString('A sua senha foi trocada', implode('', $this->rodar()));

        self::assertContains('Link para criar outra senha enviado ao e-mail de Carlos Andrade, a pedido na tela de entrar.', $this->trilha());
    }

    public function testNaoDizSeAContaExiste(): void
    {
        $antes = count($this->fila());
        self::assertSame($this->esqueci('carlos@clube.test'), $this->esqueci('ninguem@exemplo.com'));
        self::assertCount($antes + 2, $this->fila(), 'O mesmo trabalho nos dois casos: nem o tempo denuncia.');

        $cartas = $this->rodar();
        self::assertCount(1, $cartas);
        self::assertStringContainsString('Para: carlos@clube.test', $cartas[0]);
    }

    public function testOLinkDeQuemEsqueceuValeUmaHora(): void
    {
        $this->esqueci('carlos@clube.test');
        $link = $this->link($this->rodar());

        $this->relogio->avancar(3590);
        self::assertSame(200, $this->pedir('GET', $link)[0]);
        $this->relogio->avancar(20);
        self::assertSame(404, $this->pedir('GET', $link)[0]);
    }

    public function testNaoEncheACaixaDeNinguem(): void
    {
        $cartas = 0;
        for ($i = 0; $i < 6; $i++) {
            self::assertSame([303, '/esqueci/enviado'], $this->esqueci('carlos@clube.test'), 'A resposta é sempre a mesma.');
            $cartas += count($this->rodar());
        }
        self::assertSame(3, $cartas);

        for ($i = 0; $i < 20; $i++) {
            $this->esqueci("pessoa{$i}@exemplo.com");
        }
        self::assertStringContainsString('Foram muitos pedidos', $this->pedir('POST', '/esqueci', ['email' => 'outra@exemplo.com'])[1]);
    }

    public function testContaDesativadaNaoRecebe(): void
    {
        $this->c->get(Connection::class)->db()->update('usuarios', ['ativo' => 0], ['email' => 'carlos@clube.test']);
        $this->esqueci('carlos@clube.test');

        self::assertSame([], $this->rodar());
    }

    public function testEquipeEnviaOLinkSemVeLo(): void
    {
        $carlos = $this->id('carlos@clube.test');
        $this->agirComo($this->c, 'admin@clube.test');
        self::assertStringContainsString('Enviar por e-mail', $this->pedir('GET', "/gestao/usuarios/{$carlos}/link")[1]);

        [$status, $corpo, $destino] = $this->pedir('POST', "/gestao/usuarios/{$carlos}/link", ['entrega' => 'email']);
        self::assertSame([303, "/gestao/usuarios/{$carlos}"], [$status, $destino]);
        self::assertStringNotContainsString('/senha/', $corpo);

        $cartas = $this->rodar();
        self::assertCount(1, $cartas, 'O aviso seria repetido: o próprio link já chega a ela.');
        self::assertSame(200, $this->pedir('GET', $this->link($cartas))[0]);
        self::assertContains('Link para criar a senha gerado para Carlos Andrade e enviado por e-mail.', $this->trilha());
    }

    public function testQuemTemOAcessoMexidoFicaSabendo(): void
    {
        $carlos = $this->id('carlos@clube.test');
        $this->agirComo($this->c, 'admin@clube.test');

        $this->pedir('POST', "/gestao/usuarios/{$carlos}/link", ['entrega' => 'eu']);
        $cartas = $this->rodar();
        self::assertStringContainsString('Um link para criar a sua senha foi gerado', $cartas[0]);
        self::assertStringNotContainsString('/senha/', $cartas[0]);

        $this->pedir('POST', "/gestao/usuarios/{$carlos}", ['nome' => 'Carlos Andrade', 'email' => 'invasor@exemplo.com']);
        $cartas = $this->rodar();
        self::assertCount(1, $cartas);
        self::assertStringContainsString('Para: carlos@clube.test', $cartas[0], 'Ao endereço antigo: é o que a dona da conta lê.');
        self::assertStringNotContainsString('invasor@exemplo.com', $cartas[0]);

        $this->pedir('POST', "/gestao/usuarios/{$carlos}", ['nome' => 'Carlos de Andrade', 'email' => 'invasor@exemplo.com']);
        self::assertSame([], $this->rodar(), 'Corrigir o nome não é mudança de acesso.');
    }

    /**
     * @return array{int, string} status e destino
     */
    private function esqueci(string $email): array
    {
        [$status, , $destino] = $this->pedir('POST', '/esqueci', ['email' => $email]);

        return [$status, $destino];
    }

    /**
     * @return list<string> os e-mails enviados agora
     */
    private function rodar(): array
    {
        $this->relogio->avancar(1);
        self::assertSame([], $this->c->get(Trabalhador::class)->rodar()['falhas']);

        return self::correio();
    }

    /**
     * @param list<string> $cartas
     */
    private function link(array $cartas): string
    {
        self::assertSame(1, preg_match('#https://clube\.teste(/senha/[a-f0-9]{64})#', implode('', $cartas), $achado));

        return $achado[1];
    }

    private function id(string $email): int
    {
        return (int) $this->c->get(Connection::class)->db()->fetchOne('SELECT id FROM usuarios WHERE email = ?', [$email]);
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function fila(): array
    {
        return $this->c->get(Connection::class)->db()->fetchAllAssociative('SELECT * FROM tarefas');
    }

    /**
     * @return list<string>
     */
    private function trilha(): array
    {
        return array_map(strval(...), $this->c->get(AuditConnection::class)->db()->fetchFirstColumn('SELECT descricao FROM registros_auditoria'));
    }

    /**
     * @param array<string,string> $campos
     * @return array{int, string, string} status, corpo e destino
     */
    private function pedir(string $metodo, string $endereco, array $campos = []): array
    {
        $resposta = $this->c->get(HttpKernel::class)->handle(
            (new ServerRequest($metodo, $endereco, ['Sec-Fetch-Site' => 'same-origin']))->withParsedBody($campos)
        );

        return [$resposta->getStatusCode(), (string) $resposta->getBody(), $resposta->getHeaderLine('Location')];
    }
}
