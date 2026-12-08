<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Auth\ConfirmacaoDeIdentidade;
use Clube\Kernel\Auth\RespostaDaConfirmacao;
use Clube\Modules\Identidade\Domain\PapelDeAcesso;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;

/**
 * Até onde vai quem administra contas (ADR 0019). Uma regra só: ninguém dá o que não tem nem
 * mexe em quem pode mais. Vale mesmo para quem recebeu a permissão de editar usuários.
 */
final class Autoridade
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly PapelRepository $papeis,
        private readonly ConfirmacaoDeIdentidade $confirmacao,
    ) {
    }

    /**
     * Quem age pode tudo o que esta conta pode?
     */
    public function exigirSobre(int $atorId, Usuario $alvo): void
    {
        if ($alvo->administrador && !$this->ehAdministrador($atorId)) {
            throw new \DomainException('Só um administrador pode alterar a conta de outro administrador.');
        }
        $this->exigirPermissoes($atorId, $alvo->id === null ? [] : $this->papeis->permissoesDe($alvo->id));
    }

    /**
     * Quem age tem todas estas permissões?
     *
     * @param list<string> $permissoes
     */
    public function exigirPermissoes(int $atorId, array $permissoes): void
    {
        if (!$this->cobre($atorId, $permissoes)) {
            throw new \DomainException('Isso envolve permissões que você não tem. Peça a um administrador.');
        }
    }

    public function exigirAdministrador(int $atorId): void
    {
        if (!$this->ehAdministrador($atorId)) {
            throw new \DomainException('Só um administrador pode fazer isso.');
        }
    }

    /**
     * Os papéis que esta pessoa pode dar a outras.
     *
     * @return list<PapelDeAcesso>
     */
    public function papeisQuePodeDar(int $atorId): array
    {
        return array_values(array_filter(
            $this->papeis->todos(),
            fn (PapelDeAcesso $papel): bool => $this->cobre($atorId, $papel->permissoes),
        ));
    }

    /**
     * @param list<string> $permissoes
     */
    public function cobre(int $atorId, array $permissoes): bool
    {
        return $this->ehAdministrador($atorId) || array_diff($permissoes, $this->papeis->permissoesDe($atorId)) === [];
    }

    public function ehAdministrador(int $usuarioId): bool
    {
        $usuario = $this->usuarios->porId($usuarioId);

        return $usuario !== null && $usuario->ativo && $usuario->administrador;
    }

    /**
     * "É você mesmo?", para o que dá acesso total: uma tela esquecida aberta não basta.
     *
     * @param array<string,string> $prova
     */
    public function confirmar(int $atorId, string $acao, #[\SensitiveParameter] array $prova): void
    {
        match ($this->confirmacao->confirmar($atorId, $acao, $prova)) {
            RespostaDaConfirmacao::Confirmada => null,
            RespostaDaConfirmacao::Recusada => throw new \DomainException('A sua senha não confere.'),
            RespostaDaConfirmacao::Bloqueada => throw new \DomainException(
                'Foram muitas tentativas. Por segurança, aguarde alguns minutos e tente novamente.'
            ),
            RespostaDaConfirmacao::Indisponivel => throw new \DomainException('Não é possível confirmar a sua identidade agora.'),
        };
    }
}
