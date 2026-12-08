<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Doctrine\DBAL\ParameterType;
use Psr\Clock\ClockInterface;

/**
 * Refaz a corrente do começo ao fim e diz se algum registro foi alterado, apagado ou inserido
 * fora do sistema.
 */
final class ConferenciaDaTrilha
{
    private const int LOTE = 1000;

    public function __construct(
        private readonly AuditConnection $connection,
        private readonly AuditStore $store,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * Confere e guarda o resultado, para a tela mostrar.
     */
    public function conferir(): ResultadoDaConferencia
    {
        $this->store->garantirEsquema();
        $db = $this->connection->db();

        // O fim conhecido no começo: registros novos durante a conferência não atrapalham.
        $estado = $db->fetchAssociative('SELECT numero, resumo FROM trilha_estado WHERE id = 1');
        $fim = $estado === false ? 0 : (int) $estado['numero'];
        $descarte = $db->fetchAssociative('SELECT ate_numero, resumo FROM trilha_descartes ORDER BY ate_numero DESC, id DESC');
        $numero = $descarte === false ? 0 : (int) $descarte['ate_numero'];
        $resumo = $descarte === false ? Corrente::INICIO : (string) $descarte['resumo'];

        $conferidos = 0;
        $problema = $estado === false ? 'O controle da trilha foi apagado.' : null;
        while ($problema === null && $numero < $fim) {
            $lote = $db->fetchAllAssociative(
                'SELECT * FROM registros_auditoria WHERE numero > ? AND numero <= ? ORDER BY numero LIMIT ' . self::LOTE,
                [$numero, $fim],
            );
            if ($lote === []) {
                $problema = sprintf('Faltam registros depois do número %d: deveriam ir até o %d.', $numero, $fim);
            }
            foreach ($lote as $linha) {
                if ((int) $linha['numero'] !== $numero + 1) {
                    $problema = sprintf('Falta o registro número %d.', $numero + 1);
                    break;
                }
                if (!hash_equals(Corrente::resumo($resumo, $linha), (string) $linha['resumo'])) {
                    $problema = sprintf('O registro número %d não confere: ele ou o anterior foi alterado fora do sistema.', $numero + 1);
                    break;
                }
                $numero++;
                $resumo = (string) $linha['resumo'];
                $conferidos++;
            }
        }
        if ($problema === null && !hash_equals($resumo, (string) $estado['resumo'])) {
            $problema = sprintf('O fim da trilha não confere com o controle, no número %d.', $numero);
        }

        // Um registro forjado pode estar fora da sequência, mas apareceria na tela como os outros.
        if ($problema === null) {
            $soltos = (int) $db->fetchOne(
                'SELECT COUNT(*) FROM registros_auditoria WHERE numero IS NULL OR numero > (SELECT numero FROM trilha_estado WHERE id = 1)'
                . ' OR numero <= ?',
                [$descarte === false ? 0 : (int) $descarte['ate_numero']],
            );
            $problema = $soltos > 0 ? sprintf('Registros incluídos fora do sistema, sem lugar na trilha: %d.', $soltos) : null;
        }

        $resultado = new ResultadoDaConferencia($this->relogio->now(), $conferidos, $numero, $resumo, $problema);
        $db->insert('trilha_conferencias', [
            'feita_em' => $resultado->feitaEm->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
            'integra' => $resultado->integra(),
            'conferidos' => $conferidos,
            'ate_numero' => $numero,
            'resumo' => $resumo,
            'problema' => $problema,
        ], ['integra' => ParameterType::BOOLEAN]);

        return $resultado;
    }
}
