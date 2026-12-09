<?php

declare(strict_types=1);

namespace Clube\Modules\Legado\Infrastructure;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Integracao\Vinculos;
use Clube\Modules\Mensalidades\Domain\FonteDeMensalidades;
use Psr\Log\LoggerInterface;

/**
 * Escolhe de onde vêm as mensalidades pela configuração (config/legado.php). Na dúvida, de
 * lugar nenhum.
 */
final class FabricaDaFonte
{
    public const string SIMULADA = 'simulada';

    private const array AMBIENTES_DE_TESTE = ['local', 'testing'];

    public function __construct(
        private readonly Config $config,
        private readonly Vinculos $vinculos,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function criar(): FonteDeMensalidades
    {
        $simulador = $this->simulador();
        if ($simulador !== null) {
            return new TradutorDoLegado($simulador, $this->vinculos);
        }
        $fonte = (string) $this->config->get('legado.fonte', 'nenhuma');
        if (!in_array($fonte, ['', 'nenhuma'], true)) {
            $this->logger->error('Fonte de mensalidades recusada: desconhecida, ou simulada fora do desenvolvimento.', ['fonte' => $fonte]);
        }

        return new SemFonte();
    }

    public function simulador(): ?BancoSimulado
    {
        if (
            $this->config->get('legado.fonte') !== self::SIMULADA
            || !in_array($this->config->get('app.env', 'production'), self::AMBIENTES_DE_TESTE, true)
        ) {
            return null;
        }
        $arquivo = (string) $this->config->get('legado.arquivo_do_simulador', '');

        return new BancoSimulado($arquivo !== '' ? $arquivo : $this->config->basePath . '/storage/legado-simulado.json');
    }
}
