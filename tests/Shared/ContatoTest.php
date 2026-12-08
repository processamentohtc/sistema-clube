<?php

declare(strict_types=1);

namespace Clube\Tests\Shared;

use Clube\Shared\Email;
use Clube\Shared\NomeDePessoa;
use Clube\Shared\Telefone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContatoTest extends TestCase
{
    #[DataProvider('telefones')]
    public function testTelefone(string $digitado, ?string $esperado): void
    {
        if ($esperado === null) {
            $this->expectException(InvalidArgumentException::class);
        }

        self::assertSame($esperado, (new Telefone($digitado))->valor());
    }

    /**
     * @return iterable<array{string, ?string}>
     */
    public static function telefones(): iterable
    {
        yield ['11988880000', '(11) 98888-0000'];
        yield ['11 98888-0000', '(11) 98888-0000'];
        yield ['(11) 3888-0000', '(11) 3888-0000'];
        yield ['+55 11 98888.0000', '(11) 98888-0000'];
        yield ['+351 912 345 678', '+351912345678'];
        yield ['98888-0000', null];         // sem DDD
        yield ['(11) 18888-0000', null];    // celular não começa com 1
        yield ['11988880000 ramal 2', null];
        yield ["11988880000'--", null];
        yield ['+1', null];
    }

    public function testEmail(): void
    {
        self::assertSame('ana.souza+clube@exemplo.com', (new Email(' Ana.Souza+clube@Exemplo.com '))->valor());
        self::assertNull(Email::opcional('  '));

        foreach (['ana', 'ana@', 'ana@exemplo', "ana@exemplo.com\nBcc: x@y.com", '<b>@exemplo.com', str_repeat('a', 250) . '@x.com'] as $ruim) {
            try {
                new Email($ruim);
                self::fail("Deveria recusar {$ruim}");
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testNomeAceitaNomesReais(): void
    {
        foreach (["Joana D'Ávila", 'Li Wu', 'João Paulo II', 'Ana-Clara dos Santos Jr.', '王秀英', 'Bo'] as $nome) {
            self::assertSame($nome, (new NomeDePessoa($nome))->valor());
        }
    }

    public function testNomeRecusaOQueNaoENome(): void
    {
        foreach (['', 'A', '12345', '---', 'Ganhe dinheiro www.golpe.com', 'veja http://golpe.com', str_repeat('a', 121)] as $ruim) {
            try {
                new NomeDePessoa($ruim);
                self::fail("Deveria recusar {$ruim}");
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }
}
