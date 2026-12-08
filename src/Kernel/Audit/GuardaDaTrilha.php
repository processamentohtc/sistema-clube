<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Psr\Clock\ClockInterface;

/**
 * O prazo de guarda da trilha: 5 anos, definido pelo clube. A trilha tem dados pessoais, e a
 * LGPD não deixa guardá-los para sempre.
 *
 * Único lugar que apaga registros, e só do começo da corrente. O resumo do último apagado fica
 * guardado, e a conferência recomeça dele. Nunca roda pela tela.
 */
final class GuardaDaTrilha
{
    public function __construct(
        private readonly AuditConnection $connection,
        private readonly ConferenciaDaTrilha $conferencia,
        private readonly EventDispatcher $events,
        private readonly Config $config,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function anos(): int
    {
        return max(1, (int) $this->config->get('auditoria.guarda_anos', 5));
    }

    /**
     * @return int quantos registros foram descartados
     * @throws \RuntimeException se a trilha não está íntegra: descartar apagaria a prova
     */
    public function descartarVencidos(): int
    {
        $resultado = $this->conferencia->conferir();
        if (!$resultado->integra()) {
            throw new \RuntimeException('A trilha não está íntegra, e nada foi descartado. ' . $resultado->problema);
        }

        $limite = $this->relogio->now()->setTimezone(new \DateTimeZone('UTC'))->modify('-' . $this->anos() . ' years');
        $corte = $limite->format(DATE_ATOM);
        $db = $this->connection->db();

        $quantidade = $db->transactional(function () use ($db, $corte): int {
            // Só o começo contínuo: para no primeiro registro ainda dentro do prazo.
            $primeiroQueFica = $db->fetchOne('SELECT MIN(numero) FROM registros_auditoria WHERE ocorrido_em >= ?', [$corte]);
            $ultimo = $db->fetchAssociative(
                'SELECT numero, resumo FROM registros_auditoria'
                . ($primeiroQueFica === null || $primeiroQueFica === false ? '' : ' WHERE numero < ' . (int) $primeiroQueFica)
                . ' ORDER BY numero DESC LIMIT 1'
            );
            if ($ultimo === false) {
                return 0;
            }
            $apagados = (int) $db->executeStatement('DELETE FROM registros_auditoria WHERE numero <= ?', [$ultimo['numero']]);
            $db->insert('trilha_descartes', [
                'feito_em' => $this->relogio->now()->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
                'ate_numero' => $ultimo['numero'],
                'resumo' => $ultimo['resumo'],
                'quantidade' => $apagados,
                'anteriores_a' => $corte,
            ]);

            return $apagados;
        });

        if ($quantidade > 0) {
            $this->events->dispatch(new TrilhaDescartada($quantidade, $limite->format('d/m/Y')));
        }

        return $quantidade;
    }
}
