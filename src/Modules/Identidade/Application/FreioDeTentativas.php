<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Audit\AuditContext;
use Clube\Kernel\Auth\LimiteDeTentativas;
use Clube\Kernel\Config\Config;

/**
 * Limite de tentativas comum a todos os meios de autenticação e à confirmação de
 * identidade. Os números ficam em config/autenticacao.php.
 */
final class FreioDeTentativas
{
    public function __construct(
        private readonly LimiteDeTentativas $limite,
        private readonly AuditContext $contexto,
        private readonly Config $config,
    ) {
    }

    /**
     * Conta uma tentativa contra a conta e contra a rede de onde ela veio.
     *
     * @param string $conta o que identifica a conta visada; vazio se o meio não pergunta
     * @param bool $identificada a pessoa já passou por uma etapa. A conta então é contada
     *        em qualquer rede: quem chegou aqui já sabe um segredo dela, e trocar de rede não
     *        pode render mais tentativas. Antes disso, conta e rede juntas, para que um
     *        estranho não bloqueie a conta de outra pessoa.
     * @return int segundos a aguardar; 0 se pode tentar
     */
    public function contar(string $conta, bool $identificada, string $marca): int
    {
        $espera = $conta !== ''
            ? $this->tentar($this->chave($conta, $identificada), $marca, 'por_conta', 5)
            : 0;
        $espera = $espera > 0
            ? $espera
            : $this->tentar('login:endereco:' . $this->contexto->ip(), $marca, 'por_endereco', 50);

        if ($espera > 0) {
            $this->limite->desfazer($marca);
        }

        return $espera;
    }

    /**
     * Quem acertou recomeça do zero e não conta contra os outros da mesma rede. Receba
     * as marcas de todas as etapas da entrada.
     */
    public function acertou(string $conta, bool $identificada, string ...$marcas): void
    {
        foreach ($marcas as $marca) {
            $this->limite->desfazer($marca);
        }
        if ($conta !== '') {
            $this->limite->limpar($this->chave($conta, $identificada));
        }
    }

    private function chave(string $conta, bool $identificada): string
    {
        return 'login:conta:' . $conta . ($identificada ? '' : '|' . $this->contexto->ip());
    }

    private function tentar(string $chave, string $marca, string $tipo, int $padrao): int
    {
        return $this->limite->tentar(
            $chave,
            $marca,
            (int) $this->config->get('autenticacao.tentativas.' . $tipo, $padrao),
            (int) $this->config->get('autenticacao.tentativas.janela_segundos', 900),
        );
    }
}
