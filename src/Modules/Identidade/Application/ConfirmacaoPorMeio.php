<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Auth\ConfirmacaoDeIdentidade;
use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\MeiosDeAutenticacao;
use Clube\Kernel\Auth\RespostaDaConfirmacao;
use Clube\Kernel\Auth\TentativaDeAcesso;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\IdentidadeConferida;

/**
 * Confirma a identidade com um dos meios de autenticação da própria pessoa, na ordem
 * de preferência da configuração. Aplica limite de tentativas e auditoria.
 */
final class ConfirmacaoPorMeio implements ConfirmacaoDeIdentidade
{
    public function __construct(
        private readonly MeiosDeAutenticacao $meios,
        private readonly Contas $contas,
        private readonly FreioDeTentativas $freio,
        private readonly EventDispatcher $events,
        private readonly Config $config,
    ) {
    }

    public function meioPara(int $usuarioId): ?MeioDeAutenticacao
    {
        $daPessoa = $this->meios->daPessoa($usuarioId);
        foreach ((array) $this->config->get('autenticacao.confirmacao', []) as $nome) {
            if (isset($daPessoa[$nome])) {
                return $daPessoa[$nome];
            }
        }

        return null;
    }

    public function confirmar(int $usuarioId, string $acao, array $prova): RespostaDaConfirmacao
    {
        $meio = $this->meioPara($usuarioId);
        $nome = $this->contas->nome($usuarioId);
        if ($meio === null || $nome === null) {
            return RespostaDaConfirmacao::Indisponivel;
        }

        $marca = bin2hex(random_bytes(16));
        if ($this->freio->contar('usuario:' . $usuarioId, true, $marca) > 0) {
            return RespostaDaConfirmacao::Bloqueada;
        }

        $resultado = $meio->verificar(new TentativaDeAcesso($prova, $usuarioId));
        $confirmada = $resultado->identificada && $resultado->usuarioId === $usuarioId;
        if ($confirmada) {
            $this->freio->acertou('usuario:' . $usuarioId, true, $marca);
        }
        $this->events->dispatch(new IdentidadeConferida($usuarioId, $nome, $acao, $meio->rotulo(), $confirmada));

        return $confirmada ? RespostaDaConfirmacao::Confirmada : RespostaDaConfirmacao::Recusada;
    }
}
