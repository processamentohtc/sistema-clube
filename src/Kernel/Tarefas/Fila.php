<?php

declare(strict_types=1);

namespace Clube\Kernel\Tarefas;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Entrada\Texto;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Clock\ClockInterface;

/**
 * Trabalhos a fazer, no banco do sistema (ADR 0020). Posta dentro de uma Transacao, a tarefa só
 * existe se o resto também foi gravado: não se avisa de um fato que não aconteceu, nem se
 * esquece de avisar do que aconteceu.
 */
final class Fila
{
    /** Com as esperas entre elas, as tentativas levam perto de duas horas. */
    public const int TENTATIVAS = 8;

    private const int PRIMEIRA_ESPERA = 60;
    private const int MAIOR_ESPERA = 3600;

    /** Depois disso, quem reservou deve ter caído, e outro processo assume. */
    private const int RESERVA = 1800;

    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * @param array<string,mixed> $dados só o necessário para achar o que fazer: ids, não cópias
     * @param string|null $chave com a mesma chave, não entra duas vezes. Se a que existe está
     *        parada, volta a tentar; se está rodando agora, roda de novo depois
     */
    public function acrescentar(string $nome, array $dados = [], ?string $chave = null): void
    {
        $db = $this->connection->db();
        $agora = Carimbo::gravar($this->relogio->now());
        $chave = $chave === null ? $nome . ':' . bin2hex(random_bytes(16)) : $nome . ':' . $chave;

        try {
            // Transação própria: no PostgreSQL, o conflito estragaria a de quem chamou.
            $db->transactional(static fn () => $db->insert('tarefas', [
                'nome' => $nome,
                'chave' => $chave,
                'dados' => json_encode((object) $dados, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'proxima_em' => $agora,
                'criada_em' => $agora,
            ]));
        } catch (UniqueConstraintViolationException) {
            $db->executeStatement(
                'UPDATE tarefas SET parada_em = NULL, tentativas = 0, erro = NULL, proxima_em = ? WHERE chave = ? AND parada_em IS NOT NULL',
                [$agora, $chave],
            );
            $db->executeStatement('UPDATE tarefas SET de_novo = TRUE WHERE chave = ? AND reservada_ate IS NOT NULL', [$chave]);
        }
    }

    /**
     * Pega a próxima para fazer. Dois processos nunca pegam a mesma.
     *
     * @param list<string> $nomes só destas
     */
    public function reservar(array $nomes): ?TarefaReservada
    {
        $db = $this->connection->db();
        while ($nomes !== []) {
            $agora = Carimbo::gravar($this->relogio->now());
            $linha = $db->fetchAssociative(
                'SELECT * FROM tarefas WHERE parada_em IS NULL AND proxima_em <= ? AND (reservada_ate IS NULL OR reservada_ate < ?)'
                . ' AND nome IN (?) ORDER BY proxima_em, id LIMIT 1',
                [$agora, $agora, $nomes],
                [2 => ArrayParameterType::STRING],
            );
            if ($linha === false) {
                return null;
            }

            $tentativa = (int) $linha['tentativas'] + 1;
            $pegou = (int) $db->executeStatement(
                'UPDATE tarefas SET reservada_ate = ?, tentativas = ?, de_novo = FALSE WHERE id = ? AND tentativas = ? AND parada_em IS NULL',
                [Carimbo::gravar($this->relogio->now()->modify('+' . self::RESERVA . ' seconds')), $tentativa, $linha['id'], $linha['tentativas']],
            ) > 0;
            if (!$pegou) {
                continue; // outro processo foi mais rápido
            }

            /** @var array<string,mixed> $dados */
            $dados = json_decode((string) $linha['dados'], true, 32, JSON_THROW_ON_ERROR);
            $tarefa = new TarefaReservada((int) $linha['id'], (string) $linha['nome'], $dados, $tentativa);
            if ($tentativa > self::TENTATIVAS) { // derruba o processo toda vez: ninguém anotou o erro
                $this->parar($tarefa, 'A tarefa foi interrompida todas as vezes, sem dizer por quê. Veja o registro de erros do servidor.');

                continue;
            }

            return $tarefa;
        }

        return null;
    }

    public function concluir(TarefaReservada $tarefa): void
    {
        $db = $this->connection->db();
        $db->executeStatement('DELETE FROM tarefas WHERE id = ? AND tentativas = ? AND de_novo = FALSE', [$tarefa->id, $tarefa->tentativa]);
        // Pedida de novo enquanto rodava: pode não ter visto a última mudança.
        $db->executeStatement(
            'UPDATE tarefas SET tentativas = 0, reservada_ate = NULL, de_novo = FALSE, erro = NULL, proxima_em = ? WHERE id = ? AND tentativas = ?',
            [Carimbo::gravar($this->relogio->now()), $tarefa->id, $tarefa->tentativa],
        );
    }

    /**
     * @return bool ainda vai tentar sozinha?
     */
    public function falhar(TarefaReservada $tarefa, \Throwable $erro): bool
    {
        $mensagem = Texto::paraRegistro($erro->getMessage(), 1000);
        if ($erro instanceof NaoAdiantaRepetir || $tarefa->tentativa >= self::TENTATIVAS) {
            $this->parar($tarefa, $mensagem);

            return false;
        }

        $espera = min(self::MAIOR_ESPERA, self::PRIMEIRA_ESPERA * 2 ** ($tarefa->tentativa - 1));
        $this->connection->db()->executeStatement(
            'UPDATE tarefas SET reservada_ate = NULL, erro = ?, proxima_em = ? WHERE id = ? AND tentativas = ?',
            [$mensagem, Carimbo::gravar($this->relogio->now()->modify("+{$espera} seconds")), $tarefa->id, $tarefa->tentativa],
        );

        return true;
    }

    /**
     * @return list<TarefaParada> a mais recente primeiro
     */
    public function paradas(): array
    {
        return array_map(
            self::montar(...),
            $this->connection->db()->fetchAllAssociative('SELECT * FROM tarefas WHERE parada_em IS NOT NULL ORDER BY parada_em DESC, id DESC LIMIT 200'),
        );
    }

    public function parada(int $id): ?TarefaParada
    {
        $linha = $this->connection->db()->fetchAssociative('SELECT * FROM tarefas WHERE id = ? AND parada_em IS NOT NULL', [$id]);

        return $linha === false ? null : self::montar($linha);
    }

    public function contarParadas(): int
    {
        return (int) $this->connection->db()->fetchOne('SELECT COUNT(*) FROM tarefas WHERE parada_em IS NOT NULL');
    }

    public function contarEsperando(): int
    {
        return (int) $this->connection->db()->fetchOne('SELECT COUNT(*) FROM tarefas WHERE parada_em IS NULL');
    }

    /**
     * @return bool ainda estava parada?
     */
    public function repetir(int $id): bool
    {
        return (int) $this->connection->db()->executeStatement(
            'UPDATE tarefas SET parada_em = NULL, tentativas = 0, proxima_em = ? WHERE id = ? AND parada_em IS NOT NULL',
            [Carimbo::gravar($this->relogio->now()), $id],
        ) > 0;
    }

    /**
     * @return bool ainda estava parada?
     */
    public function descartar(int $id): bool
    {
        return (int) $this->connection->db()->executeStatement('DELETE FROM tarefas WHERE id = ? AND parada_em IS NOT NULL', [$id]) > 0;
    }

    private function parar(TarefaReservada $tarefa, string $motivo): void
    {
        $this->connection->db()->executeStatement(
            'UPDATE tarefas SET reservada_ate = NULL, parada_em = ?, erro = ? WHERE id = ? AND tentativas = ?',
            [Carimbo::gravar($this->relogio->now()), $motivo, $tarefa->id, $tarefa->tentativa],
        );
    }

    /**
     * @param array<string,mixed> $linha
     */
    private static function montar(array $linha): TarefaParada
    {
        return new TarefaParada(
            (int) $linha['id'],
            (string) $linha['nome'],
            (int) $linha['tentativas'],
            Carimbo::ler($linha['parada_em']) ?? throw new \LogicException('Só tarefas paradas.'),
            (string) $linha['erro'],
        );
    }
}
