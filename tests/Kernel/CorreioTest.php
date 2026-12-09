<?php

declare(strict_types=1);

namespace Clube\Tests\Kernel;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Correio\Carta;
use Clube\Kernel\Correio\CorreioSmtp;
use Clube\Kernel\Correio\FabricaDoCorreio;
use Clube\Kernel\Support\EnderecoOficial;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

final class CorreioTest extends TestCase
{
    public function testACartaEhClaraETemOLinkLogoNoComeco(): void
    {
        $carta = (new Carta('ana@exemplo.com', 'Crie a sua senha', 'Ana Souza', ['Primeiro.', 'Segundo.']))->comLink('Criar a senha', 'https://clube.teste/senha/abc');

        self::assertSame("Olá, Ana.\n\nPrimeiro.\n\nCriar a senha:\nhttps://clube.teste/senha/abc\n\nSegundo.\n\nHarmonia\n", $carta->texto('Harmonia'));
    }

    public function testEnviaComRemetenteDoClube(): void
    {
        $transporte = $this->transporte();
        (new CorreioSmtp($transporte, 'sistema@clube.com.br', 'Harmonia Tênis Clube'))
            ->enviar(new Carta('ana@exemplo.com', "Assunto\r\nBcc: outro@exemplo.com", 'Ana', ['Oi.']));

        $email = $transporte->recebido;
        self::assertInstanceOf(Email::class, $email);
        self::assertSame('sistema@clube.com.br', $email->getFrom()[0]->getAddress());
        self::assertSame([], $email->getBcc());
        self::assertDoesNotMatchRegularExpression('/^Bcc:/mi', $email->toString(), 'Quebra de linha no assunto não cria destinatário.');
    }

    public function testFalhaViraExcecaoParaAFilaTentarDeNovo(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('O servidor de e-mail não aceitou');
        (new CorreioSmtp($this->transporte(new TransportException('caixa cheia')), 'a@b.com', 'x'))->enviar(new Carta('ana@exemplo.com', 'x', 'Ana', []));
    }

    /**
     * @param array<string,mixed> $config
     */
    #[DataProvider('configuracoes')]
    public function testSoLigaComTudoNoLugar(array $config, bool $ligado): void
    {
        $diario = new class () extends AbstractLogger {
            public string $tudo = '';

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->tudo .= $message . json_encode($context);
            }
        };
        $c = new Config($config, '');

        self::assertSame($ligado, (new FabricaDoCorreio($c, new EnderecoOficial($c), $diario))->criar()->ligado());
        self::assertStringNotContainsString('s3nh4', $diario->tudo, 'A senha do servidor não vai para o registro de erros.');
    }

    /**
     * @return iterable<string, array{array<string,mixed>, bool}>
     */
    public static function configuracoes(): iterable
    {
        $app = ['env' => 'production', 'url' => 'https://clube.teste'];
        $smtp = ['dsn' => 'smtp://usuario:s3nh4@servidor:587', 'remetente' => 'a@b.com'];
        yield 'completo' => [['app' => $app, 'correio' => $smtp], true];
        yield 'sem endereço oficial' => [['app' => ['url' => ''] + $app, 'correio' => $smtp], false];
        yield 'sem servidor' => [['app' => $app, 'correio' => ['dsn' => ''] + $smtp], false];
        yield 'remetente errado' => [['app' => $app, 'correio' => ['remetente' => 'clube'] + $smtp], false];
        yield 'servidor ilegível' => [['app' => $app, 'correio' => ['dsn' => 'xpto://usuario:s3nh4@servidor'] + $smtp], false];
        yield 'arquivo em produção' => [['app' => $app, 'correio' => ['dsn' => 'arquivo']], false];
        yield 'arquivo em desenvolvimento' => [['app' => ['env' => 'local'] + $app, 'correio' => ['dsn' => 'arquivo']], true];
    }

    /**
     * @return TransportInterface&object{recebido:?RawMessage}
     */
    private function transporte(?TransportException $falha = null): TransportInterface
    {
        return new class ($falha) implements TransportInterface {
            public ?RawMessage $recebido = null;

            public function __construct(private readonly ?TransportException $falha)
            {
            }

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                if ($this->falha !== null) {
                    throw $this->falha;
                }
                $this->recebido = $message;

                return null;
            }

            public function __toString(): string
            {
                return 'teste';
            }
        };
    }
}
