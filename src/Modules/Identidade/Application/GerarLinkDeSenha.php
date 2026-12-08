<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\LinkDeSenhaGerado;
use Clube\Modules\Identidade\Domain\LinksDeSenha;
use Clube\Modules\Identidade\Domain\UsuarioRepository;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: gerar o link com que outra pessoa cria a própria senha, na primeira vez ou se
 * esqueceu. Quem gera nunca conhece a senha. A atual continua valendo até o link ser usado.
 */
final class GerarLinkDeSenha
{
    public const int HORAS = 48;

    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly Autoridade $autoridade,
        private readonly LinksDeSenha $links,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @param array<string,string> $prova exigida se a conta for de um administrador
     * @return string código do link
     */
    public function executar(int $atorId, int $id, #[\SensitiveParameter] array $prova): string
    {
        if ($id === $atorId) {
            throw new \DomainException('Para trocar a sua senha, use “Minha conta”.');
        }
        $usuario = $this->usuarios->porId($id) ?? throw new \DomainException('Não encontramos esta conta.');
        if (!$usuario->ativo) {
            throw new \DomainException('Esta conta está desativada. Reative-a antes.');
        }
        // Quem tem o link entra como a pessoa: só para quem já pode tudo o que ela pode.
        $this->autoridade->exigirSobre($atorId, $usuario);
        if ($usuario->administrador) {
            $this->autoridade->confirmar($atorId, 'gerar o link de senha de um administrador', $prova);
        }

        $codigo = $this->links->criar($id, $this->relogio->now()->modify('+' . self::HORAS . ' hours'));
        $this->events->dispatch(new LinkDeSenhaGerado($id, $usuario->nome));

        return $codigo;
    }
}
