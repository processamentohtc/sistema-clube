<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\AdministradorMudou;
use Clube\Modules\Identidade\Domain\UsuarioRepository;

/**
 * Caso de uso: dar ou tirar o acesso total. Só um administrador, com a própria senha, e nunca
 * sobre si mesmo: assim sempre sobra ao menos um.
 */
final class MudarAdministrador
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly Autoridade $autoridade,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param array<string,string> $prova
     */
    public function executar(int $atorId, int $id, bool $administrador, #[\SensitiveParameter] array $prova): void
    {
        $this->autoridade->exigirAdministrador($atorId);
        if ($id === $atorId) {
            throw new \DomainException('Você não pode mudar o próprio acesso. Peça a outro administrador.');
        }
        $usuario = $this->usuarios->porId($id) ?? throw new \DomainException('Não encontramos esta conta.');
        if (!$usuario->ativo) {
            throw new \DomainException('Esta conta está desativada. Reative-a antes.');
        }
        $depois = $usuario->comAdministrador($administrador); // recusa a conta de um associado
        $this->autoridade->confirmar($atorId, 'mudar quem é administrador', $prova);

        $this->usuarios->salvar($depois);
        if ($usuario->administrador !== $administrador) {
            $this->events->dispatch(new AdministradorMudou($id, $usuario->nome, $administrador));
        }
    }
}
