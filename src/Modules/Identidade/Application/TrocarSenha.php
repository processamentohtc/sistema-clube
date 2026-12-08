<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Auth\ConfirmacaoDeIdentidade;
use Clube\Kernel\Auth\RespostaDaConfirmacao;
use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\ProtetorDeSenha;
use Clube\Modules\Identidade\Domain\SenhaAlterada;
use Clube\Modules\Identidade\Domain\SenhaNova;

/**
 * Caso de uso: a pessoa troca a própria senha. Exige confirmar a identidade, mesmo já
 * tendo entrado: um computador esquecido aberto não basta. Encerra as sessões abertas
 * em outros aparelhos.
 */
final class TrocarSenha
{
    public function __construct(
        private readonly ConfirmacaoDeIdentidade $confirmacao,
        private readonly Contas $contas,
        private readonly Credenciais $credenciais,
        private readonly ProtetorDeSenha $protetor,
        private readonly SessionAuth $sessao,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param array<string,string> $prova
     */
    public function executar(int $usuarioId, array $prova, #[\SensitiveParameter] string $novaSenha): void
    {
        $nome = $this->contas->nome($usuarioId) ?? throw new \DomainException('Conta não encontrada.');
        $senha = new SenhaNova($novaSenha);
        $senha->recusarSeContem([$nome, $this->contas->email($usuarioId)]);

        match ($this->confirmacao->confirmar($usuarioId, 'trocar a senha', $prova)) {
            RespostaDaConfirmacao::Confirmada => null,
            RespostaDaConfirmacao::Recusada => throw new \DomainException('A senha atual não confere.'),
            RespostaDaConfirmacao::Bloqueada => throw new \DomainException(
                'Foram muitas tentativas. Por segurança, aguarde alguns minutos e tente novamente.'
            ),
            RespostaDaConfirmacao::Indisponivel => throw new \DomainException(
                'Não é possível confirmar sua identidade agora. Procure a secretaria.'
            ),
        };

        $this->credenciais->definir($usuarioId, $this->protetor->meio(), $this->protetor->proteger($senha->valor));
        $this->sessao->encerrarTodas($usuarioId);
        $this->sessao->abrir($usuarioId); // este aparelho continua
        $this->events->dispatch(new SenhaAlterada($usuarioId, $nome));
    }
}
