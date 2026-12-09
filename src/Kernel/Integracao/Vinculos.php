<?php

declare(strict_types=1);

namespace Clube\Kernel\Integracao;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Doctrine\DBAL\ArrayParameterType;
use Psr\Clock\ClockInterface;

/**
 * Qual registro de outro sistema corresponde a qual registro nosso (ADR 0009). A chave de lá
 * fica só aqui: nunca vira chave nossa nem aparece no domínio.
 */
final class Vinculos
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @param list<int> $nossos
     * @return array<int,string> id nosso => chave de lá; só os que têm vínculo
     */
    public function externos(string $sistema, string $tipo, array $nossos): array
    {
        $externos = [];
        $linhas = $nossos === [] ? [] : $this->connection->db()->fetchAllAssociative(
            'SELECT nosso, externo FROM vinculos WHERE sistema = ? AND tipo = ? AND nosso IN (?)',
            [$sistema, $tipo, $nossos],
            [2 => ArrayParameterType::INTEGER],
        );
        foreach ($linhas as $linha) {
            $externos[(int) $linha['nosso']] = (string) $linha['externo'];
        }

        return $externos;
    }

    /**
     * Cria ou troca o vínculo de um registro nosso.
     *
     * @return bool falso se a chave de lá já é de outro registro nosso: uma pessoa precisa ver
     */
    public function ligar(string $sistema, string $tipo, string $externo, int $nosso): bool
    {
        $db = $this->connection->db();

        return $db->transactional(function () use ($db, $sistema, $tipo, $externo, $nosso): bool {
            $dono = $db->fetchOne('SELECT nosso FROM vinculos WHERE sistema = ? AND tipo = ? AND externo = ?', [$sistema, $tipo, $externo]);
            if ($dono !== false) {
                return (int) $dono === $nosso;
            }
            $this->desligar($sistema, $tipo, $nosso);
            $db->insert('vinculos', [
                'sistema' => $sistema,
                'tipo' => $tipo,
                'externo' => $externo,
                'nosso' => $nosso,
                'criado_em' => Carimbo::gravar($this->relogio->now()),
            ]);

            return true;
        });
    }

    public function desligar(string $sistema, string $tipo, int $nosso): void
    {
        $this->connection->db()->delete('vinculos', ['sistema' => $sistema, 'tipo' => $tipo, 'nosso' => $nosso]);
    }
}
