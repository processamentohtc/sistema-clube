<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\LinksDeSenha;
use Clube\Modules\Identidade\Domain\SituacaoDaContaMudou;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;

/**
 * Caso de uso: desativar ou reativar uma conta. Desativada, a pessoa sai na hora de todos os
 * aparelhos e não entra mais; o histórico continua.
 */
final class MudarSituacaoDaConta
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly Autoridade $autoridade,
        private readonly LinksDeSenha $links,
        private readonly SessionAuth $sessao,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $atorId, int $id, bool $ativa): void
    {
        if ($id === $atorId) {
            throw new \DomainException('Você não pode desativar a própria conta.');
        }
        $usuario = $this->usuarios->porId($id) ?? throw new \DomainException('Não encontramos esta conta.');
        $this->autoridade->exigirSobre($atorId, $usuario);
        if ($usuario->administrador && !$ativa) {
            throw new \DomainException('Antes de desativar, retire o acesso de administrador desta conta.');
        }

        $this->mudar($usuario, $ativa, null);
    }

    /**
     * O associado saiu do clube: a conta do portal sai junto.
     */
    public function associadoExcluido(int $associadoId): void
    {
        $usuario = $this->usuarios->doAssociado($associadoId);
        if ($usuario !== null) {
            $this->mudar($usuario, false, 'o associado foi excluído');
        }
    }

    private function mudar(Usuario $usuario, bool $ativa, ?string $motivo): void
    {
        if ($usuario->ativo === $ativa || $usuario->id === null) {
            return;
        }
        $this->usuarios->salvar($usuario->comSituacao($ativa));
        $this->sessao->encerrarTodas($usuario->id);
        $this->links->cancelar($usuario->id);
        $this->events->dispatch(new SituacaoDaContaMudou($usuario->id, $usuario->nome, $ativa, $motivo));
    }
}
