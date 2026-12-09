<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Kernel\Auth\ConfirmacaoDeIdentidade;
use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Modules\Identidade\Application\TrocarSenha;
use Clube\Modules\Identidade\Domain\SenhaNova;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * "Minha conta": o que qualquer pessoa que entrou pode fazer com o próprio acesso,
 * seja da equipe ou do portal. Age sempre sobre a pessoa da sessão.
 */
final class ContaController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly ConfirmacaoDeIdentidade $confirmacao,
        private readonly TrocarSenha $trocarSenha,
    ) {
    }

    public function mostrar(ServerRequestInterface $request): string
    {
        return $this->tela($request);
    }

    /**
     * "Continuar" no aviso de que a sessão vai terminar. Chegar até aqui já a renovou.
     */
    public function continuar(ServerRequestInterface $request): string
    {
        return 'Sessão renovada.';
    }

    public function trocarSenha(ServerRequestInterface $request): string
    {
        $usuario = $this->usuario($request);
        $meio = $this->confirmacao->meioPara($usuario['id']);
        $entrada = Entrada::doFormulario($request);

        try {
            [$prova, $nova, $repetida] = $entrada->ler(static fn (Leitor $l): array => [
                $meio?->ler($l, true) ?? [],
                $l->segredo('senha_nova', 'Nova senha', 1024, new Aceito(static fn (string $v): SenhaNova => new SenhaNova($v))),
                $l->segredo('senha_repetida', 'Repita a nova senha'),
            ]);
            if ($nova !== $repetida) {
                throw new \DomainException('As duas senhas novas não são iguais. Digite-as de novo.');
            }
            $this->trocarSenha->executar($usuario['id'], $prova, $nova);
        } catch (\DomainException $e) {
            return $this->tela($request, erro: $e->getMessage(), erros: $entrada->erros());
        }

        return $this->tela($request, sucesso: 'Senha trocada. Os outros aparelhos precisarão entrar de novo.');
    }

    /**
     * @param array<string,string> $erros
     */
    private function tela(
        ServerRequestInterface $request,
        ?string $sucesso = null,
        ?string $erro = null,
        array $erros = [],
    ): string {
        $usuario = $this->usuario($request);

        return $this->twig->render('@Identidade/conta.html.twig', [
            'usuario' => $usuario,
            'meio' => $this->confirmacao->meioPara($usuario['id']),
            'sucesso' => $sucesso,
            'erro' => $erro,
            'erros' => $erros,
        ]);
    }

    /**
     * @return array{id:int, nome:string, email:string, operacional:bool}
     */
    private function usuario(ServerRequestInterface $request): array
    {
        /** @var array{id:int, nome:string, email:string, operacional:bool} $usuario a área 'conta' garante o login */
        $usuario = $request->getAttribute('user');

        return $usuario;
    }
}
