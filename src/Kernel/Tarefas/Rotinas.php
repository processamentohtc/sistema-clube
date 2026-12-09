<?php

declare(strict_types=1);

namespace Clube\Kernel\Tarefas;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Clock\ClockInterface;

/**
 * Põe na Fila o que está na hora de rodar outra vez.
 */
final class Rotinas
{
    /** Marca que o servidor está chamando o comando. */
    private const string SINAL_DE_VIDA = 'tarefas:rodar';

    public function __construct(
        private readonly RegistroDeTarefas $registro,
        private readonly Fila $fila,
        private readonly Connection $connection,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function chamar(): void
    {
        $this->vez(self::SINAL_DE_VIDA, 0, static function (): void {
        });
        foreach ($this->registro->rotinas() as $nome => $minutos) {
            $this->vez($nome, $minutos, fn () => $this->fila->acrescentar($nome, chave: 'rotina'));
        }
    }

    public function ultimaRodada(): ?\DateTimeImmutable
    {
        $quando = $this->connection->db()->fetchOne('SELECT ultima_em FROM rotinas WHERE nome = ?', [self::SINAL_DE_VIDA]);

        return $quando === false ? null : Carimbo::ler($quando);
    }

    /**
     * De dois processos ao mesmo tempo, só um ganha a vez.
     *
     * @param \Closure(): void $fazer
     */
    private function vez(string $nome, int $minutos, \Closure $fazer): void
    {
        $db = $this->connection->db();
        $agora = $this->relogio->now();
        $db->transactional(static function () use ($db, $nome, $minutos, $agora, $fazer): void {
            $ganhou = (int) $db->executeStatement(
                'UPDATE rotinas SET ultima_em = ? WHERE nome = ? AND ultima_em <= ?',
                [Carimbo::gravar($agora), $nome, Carimbo::gravar($agora->modify("-{$minutos} minutes"))],
            ) > 0;
            if (!$ganhou && $db->fetchOne('SELECT nome FROM rotinas WHERE nome = ?', [$nome]) === false) {
                try {
                    $db->transactional(static fn () => $db->insert('rotinas', ['nome' => $nome, 'ultima_em' => Carimbo::gravar($agora)]));
                    $ganhou = true;
                } catch (UniqueConstraintViolationException) {
                    // outro processo acabou de criar
                }
            }
            if ($ganhou) {
                $fazer();
            }
        });
    }
}
