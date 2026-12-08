<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

use Clube\Kernel\Config\Config;
use Psr\Container\ContainerInterface;

/**
 * Os meios ligados em config/autenticacao.php, na ordem em que aparecem na tela.
 */
final class MeiosDeAutenticacao
{
    /** @var array<string,MeioDeAutenticacao>|null */
    private ?array $meios = null;

    public function __construct(
        private readonly Config $config,
        private readonly ContainerInterface $container,
    ) {
    }

    /**
     * @return array<string,MeioDeAutenticacao> nome => meio
     */
    public function todos(): array
    {
        if ($this->meios !== null) {
            return $this->meios;
        }

        $this->meios = [];
        foreach ((array) $this->config->get('autenticacao.meios', []) as $classe) {
            $meio = $this->container->get((string) $classe);
            if (!$meio instanceof MeioDeAutenticacao) {
                throw new \InvalidArgumentException(sprintf('%s não é um MeioDeAutenticacao.', (string) $classe));
            }
            $this->meios[$meio->nome()] = $meio;
        }

        return $this->meios;
    }

    /**
     * Os que podem começar uma entrada.
     *
     * @return array<string,MeioDeAutenticacao>
     */
    public function paraEntrar(): array
    {
        return array_filter($this->todos(), static fn (MeioDeAutenticacao $m): bool => $m->identificaSozinho());
    }

    /**
     * Os que esta pessoa pode usar agora, fora os já usados nesta entrada.
     *
     * @param list<string> $jaUsados
     * @return array<string,MeioDeAutenticacao>
     */
    public function daPessoa(int $usuarioId, array $jaUsados = []): array
    {
        return array_filter(
            $this->todos(),
            static fn (MeioDeAutenticacao $m): bool => !in_array($m->nome(), $jaUsados, true)
                && $m->disponivelPara($usuarioId),
        );
    }
}
