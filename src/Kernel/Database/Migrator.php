<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Clube\Kernel\Support\Relogio;
use Doctrine\DBAL\Connection as DbalConnection;
use Psr\Clock\ClockInterface;

/**
 * Aplica as migrations de todas as pastas em ordem de nome, uma vez cada, dentro de
 * transação. Registra as aplicadas na tabela `migrations`.
 *
 * As dos módulos começam pela data e hora (2026_12_08_170000_setores.php): a ordem é a de
 * criação, e dois módulos feitos ao mesmo tempo não disputam o mesmo número.
 */
final class Migrator
{
    /**
     * @param list<string> $pastas
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly array $pastas,
        private readonly ClockInterface $relogio = new Relogio(),
    ) {
    }

    /**
     * @return list<string> nomes das migrations aplicadas nesta execução
     */
    public function run(): array
    {
        $db = $this->connection->db();
        $this->garantirControle($db);

        /** @var list<string> $jaAplicadas */
        $jaAplicadas = $db->fetchFirstColumn('SELECT arquivo FROM migrations');
        foreach ($jaAplicadas as $nome) {
            if (str_ends_with($nome, '.sql')) {
                throw new \RuntimeException(
                    'Este banco é de uma versão anterior à fase E3 e não pode ser atualizado. '
                    . 'Em desenvolvimento, recrie-o com: composer recriar'
                );
            }
        }

        $executadas = [];
        foreach ($this->arquivos() as $nome => $arquivo) {
            if (in_array($nome, $jaAplicadas, true)) {
                continue;
            }

            $migration = require $arquivo;
            if (!$migration instanceof Migration) {
                throw new \RuntimeException("{$nome} deve devolver uma classe que estende Migration.");
            }

            $this->connection->alterarEstrutura(function (DbalConnection $db) use ($migration, $nome): void {
                $esquema = new Esquema($db);
                $migration->estrutura($esquema);
                $esquema->aplicar();
                $migration->dados($db);
                $db->insert('migrations', [
                    'arquivo' => $nome,
                    'aplicada_em' => Carimbo::gravar($this->relogio->now()),
                ]);
            });

            $executadas[] = $nome;
        }

        return $executadas;
    }

    /**
     * @return list<string> as que run() aplicaria
     */
    public function pendentes(): array
    {
        $db = $this->connection->db();
        $aplicadas = (new Esquema($db))->existe('migrations') ? $db->fetchFirstColumn('SELECT arquivo FROM migrations') : [];

        return array_values(array_diff(array_keys($this->arquivos()), $aplicadas));
    }

    /**
     * @return array<string,string> nome => caminho, em ordem de nome
     */
    private function arquivos(): array
    {
        $arquivos = [];
        foreach ($this->pastas as $pasta) {
            foreach (glob($pasta . '/*.php') ?: [] as $arquivo) {
                $nome = basename($arquivo);
                if (isset($arquivos[$nome])) {
                    throw new \RuntimeException("Duas migrations com o mesmo nome: {$arquivos[$nome]} e {$arquivo}.");
                }
                $arquivos[$nome] = $arquivo;
            }
        }
        ksort($arquivos, SORT_STRING);

        return $arquivos;
    }

    private function garantirControle(DbalConnection $db): void
    {
        $esquema = new Esquema($db);
        if (!$esquema->existe('migrations')) {
            $esquema->criar('migrations', static function (Tabela $t): void {
                $t->texto('arquivo', 190);
                $t->dataHora('aplicada_em');
                $t->chavePrimaria('arquivo');
            });
            $esquema->aplicar();
        }
    }
}
