<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Database\Transacao;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\AdministradorCriado;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\ProtetorDeSenha;
use Clube\Modules\Identidade\Domain\SenhaNova;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;

/**
 * Caso de uso: criar a primeira conta de uma instalação, que não tem por onde entrar.
 */
final class CriarAdministrador
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly Credenciais $credenciais,
        private readonly ProtetorDeSenha $protetor,
        private readonly Transacao $transacao,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(string $nome, string $email, #[\SensitiveParameter] string $senha): void
    {
        $usuario = new Usuario(null, $nome, $email, administrador: true);
        $nova = new SenhaNova($senha);
        $nova->recusarSeContem([$usuario->nome, $usuario->email]);
        if ($this->usuarios->emailEmUso($usuario->email)) {
            throw new \DomainException('Já existe uma conta com este e-mail.');
        }

        $id = $this->transacao->executar(function () use ($usuario, $nova): int {
            $id = $this->usuarios->salvar($usuario);
            $this->credenciais->definir($id, $this->protetor->meio(), $this->protetor->proteger($nova->valor));

            return $id;
        });
        $this->events->dispatch(new AdministradorCriado($id, $usuario->nome));
    }
}
