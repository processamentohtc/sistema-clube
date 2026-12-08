<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\NaoEncontrado;
use Clube\Modules\Identidade\Application\CriarSenhaPeloLink;
use Clube\Modules\Identidade\Domain\SenhaNova;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Página PÚBLICA em que a pessoa cria a senha pelo link recebido. Abrir não gasta o link:
 * aplicativos de mensagem abrem endereços sozinhos para mostrar uma prévia.
 */
final class SenhaPorLinkController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly CriarSenhaPeloLink $criar,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function abrir(ServerRequestInterface $request, array $vars): string
    {
        return $this->tela($vars['chave'], null, []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function criar(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $entrada = Entrada::doFormulario($request);

        try {
            [$nova, $repetida] = $entrada->ler(static fn (Leitor $l): array => [
                $l->segredo('senha_nova', 'Senha', 1024, new Aceito(static fn (string $v): SenhaNova => new SenhaNova($v))),
                $l->segredo('senha_repetida', 'Repita a senha'),
            ]);
            if ($nova !== $repetida) {
                throw new \DomainException('As duas senhas não são iguais. Digite-as de novo.');
            }
            $this->criar->executar($vars['chave'], $nova);
        } catch (\DomainException $e) {
            return $this->tela($vars['chave'], $e->getMessage(), $entrada->erros());
        }

        return $this->psr17->createResponse(303)->withHeader('Location', '/senha-criada');
    }

    public function criada(ServerRequestInterface $request): string
    {
        return $this->twig->render('@Identidade/senha_criada.html.twig');
    }

    /**
     * @param array<string,string> $erros
     */
    private function tela(#[\SensitiveParameter] string $chave, ?string $erro, array $erros): string
    {
        $usuario = $this->criar->dono($chave) ?? throw new NaoEncontrado(
            'Este link não vale mais: ele pode ter vencido, já ter sido usado ou ter sido trocado por outro. Peça um novo a quem o enviou.'
        );

        return $this->twig->render('@Identidade/senha_por_link.html.twig', [
            'nome' => explode(' ', $usuario->nome)[0],
            'email' => $usuario->email,
            'chave' => $chave,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }
}
