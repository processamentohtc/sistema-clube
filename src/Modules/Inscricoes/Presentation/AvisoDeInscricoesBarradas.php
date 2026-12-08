<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Support\AvisoInterno;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\InscricoesBarradas;

/**
 * Conta à equipe que convidados foram barrados pelo limite de inscrições da mesma
 * rede — o que acontece num evento grande, com todos no Wi-Fi do clube.
 */
final class AvisoDeInscricoesBarradas
{
    public function __construct(
        private readonly InscricoesBarradas $barradas,
        private readonly EventoRepository $eventos,
        private readonly Config $config,
    ) {
    }

    /**
     * @return list<AvisoInterno>
     */
    public function avisos(): array
    {
        $avisos = [];
        foreach ($this->barradas->recentes() as $barrada) {
            $evento = $this->eventos->porId($barrada['eventoId']);
            if ($evento === null) {
                continue;
            }

            $avisos[] = new AvisoInterno(
                texto: sprintf(
                    'Convidados não conseguiram se inscrever em “%s”: %s, a última em %s. '
                    . 'O sistema aceita até %d inscrições por hora vindas da mesma rede. '
                    . 'Se havia muita gente no Wi-Fi do clube, oriente os convidados a usar a internet do celular '
                    . 'e peça ao responsável técnico para aumentar o limite. Se não era esperado, pode ser abuso.',
                    $evento->titulo(),
                    $barrada['vezes'] === 1 ? '1 tentativa barrada' : $barrada['vezes'] . ' tentativas barradas',
                    $barrada['ultimaEm']
                        ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
                        ->format('d/m \à\s H:i'),
                    (int) $this->config->get('seguranca.inscricoes_publicas.limite', 30),
                ),
                endereco: '/gestao/eventos/' . $barrada['eventoId'] . '/inscricoes',
                rotulo: 'Ver inscritos',
            );
        }

        return $avisos;
    }
}
