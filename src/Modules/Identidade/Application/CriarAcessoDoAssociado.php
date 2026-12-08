<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioCriado;
use Clube\Modules\Identidade\Domain\UsuarioRepository;

/**
 * Caso de uso: dar a um associado a conta com que ele entra no portal. Uma por associado.
 */
final class CriarAcessoDoAssociado
{
    public function __construct(
        private readonly AssociadoRepository $associados,
        private readonly UsuarioRepository $usuarios,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $associadoId, string $email): int
    {
        $associado = $this->associados->porId($associadoId) ?? throw new \DomainException('Não encontramos este associado.');
        if ($this->usuarios->doAssociado($associadoId) !== null) {
            throw new \DomainException('Este associado já tem acesso ao portal.');
        }
        $usuario = new Usuario(null, $associado->nome(), $email, associadoId: $associadoId);
        if ($this->usuarios->emailEmUso($usuario->email)) {
            throw new \DomainException('Já existe uma conta com este e-mail.');
        }

        $id = $this->usuarios->salvar($usuario);
        $this->events->dispatch(new UsuarioCriado($id, $usuario->nome, 'associado, com acesso ao portal'));

        return $id;
    }
}
