<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Database\Transacao;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\LinksDeSenha;
use Clube\Modules\Identidade\Domain\ProtetorDeSenha;
use Clube\Modules\Identidade\Domain\SenhaCriadaPorLink;
use Clube\Modules\Identidade\Domain\SenhaNova;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;

/**
 * Caso de uso: a pessoa abre o link que recebeu e cria a senha. O link morre no uso, e as
 * sessões abertas são encerradas.
 */
final class CriarSenhaPeloLink
{
    public function __construct(
        private readonly LinksDeSenha $links,
        private readonly UsuarioRepository $usuarios,
        private readonly Credenciais $credenciais,
        private readonly ProtetorDeSenha $protetor,
        private readonly SessionAuth $sessao,
        private readonly Transacao $transacao,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * De quem é o link, se ele ainda vale.
     */
    public function dono(#[\SensitiveParameter] string $codigo): ?Usuario
    {
        $id = $this->links->dono($codigo);
        $usuario = $id === null ? null : $this->usuarios->porId($id);

        return $usuario !== null && $usuario->ativo ? $usuario : null;
    }

    public function executar(#[\SensitiveParameter] string $codigo, #[\SensitiveParameter] string $senha): void
    {
        $usuario = $this->dono($codigo);
        if ($usuario === null || $usuario->id === null) {
            throw new \DomainException('Este link não vale mais. Peça outro a quem o enviou.');
        }
        $nova = new SenhaNova($senha); // senha fraca não gasta o link
        $nova->recusarSeContem([$usuario->nome, $usuario->email]);
        $protegida = $this->protetor->proteger($nova->valor);

        $id = $usuario->id;
        $this->transacao->executar(function () use ($codigo, $id, $protegida): void {
            if ($this->links->usar($codigo) !== $id) {
                throw new \DomainException('Este link já foi usado. Peça outro a quem o enviou.');
            }
            $this->credenciais->definir($id, $this->protetor->meio(), $protegida);
            $this->sessao->encerrarTodas($id);
        });
        $this->events->dispatch(new SenhaCriadaPorLink($id, $usuario->nome));
    }
}
