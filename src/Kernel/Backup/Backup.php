<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

use Clube\Kernel\Audit\AuditConnection;
use Clube\Kernel\Audit\AuditStore;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Esquema;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Module\Catalogo;
use Doctrine\DBAL\Connection as DbalConnection;
use Doctrine\DBAL\ParameterType;
use Psr\Clock\ClockInterface;

/**
 * Copia e restaura os dois bancos (ADR 0022). O arquivo não depende do banco: um backup feito em
 * SQLite pode ser restaurado em PostgreSQL.
 */
final class Backup
{
    public function __construct(
        private readonly Connection $operacional,
        private readonly AuditConnection $auditoria,
        private readonly AuditStore $trilha,
        private readonly Catalogo $catalogo,
        private readonly EventDispatcher $events,
        private readonly Config $config,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * Grava e confere relendo o arquivo inteiro: backup que nunca foi lido é uma esperança.
     *
     * @return string caminho do arquivo
     */
    public function fazer(string $pasta): string
    {
        $chave = ChaveDeBackup::daConfiguracao($this->config);
        if (!is_dir($pasta) && !@mkdir($pasta, 0700, true) && !is_dir($pasta)) {
            throw new \RuntimeException('A pasta dos backups não existe e não pôde ser criada.');
        }
        $agora = $this->relogio->now()->setTimezone(new \DateTimeZone(date_default_timezone_get()));
        $final = $pasta . '/' . PastaDeBackups::nome($agora);
        $parcial = $final . '.parcial';
        @unlink($parcial);

        try {
            $escritor = new EscritorDeBackup($parcial, $chave);
            $escritor->linha(['feito_em' => $agora->format(DATE_ATOM)]);
            $totais = [];
            foreach ($this->bancos() as $banco => $conexao) {
                $conexao->fotografar(static function (DbalConnection $db) use ($escritor, $banco, &$totais): void {
                    $escritor->linha(['banco' => $banco, 'versao' => self::versao($db)]);
                    foreach (array_keys((new Esquema($db))->tabelasEmOrdem()) as $tabela) {
                        $totais["{$banco}.{$tabela}"] = self::copiar($db, $escritor, $tabela);
                    }
                });
            }
            $escritor->linha(['totais' => $totais]);
            $escritor->fechar();

            $registros = $this->conferir($parcial)['registros'];
            if (!rename($parcial, $final)) {
                throw new \RuntimeException('O backup foi feito, mas não pôde receber o nome final.');
            }
        } finally {
            @unlink($parcial);
        }
        $this->events->dispatch(new BackupFeito(basename($final), $registros));

        return $final;
    }

    /**
     * Abre o arquivo inteiro e compara o que há nele com o que deveria haver.
     *
     * @return array{feito_em:string, registros:int}
     * @throws BackupIlegivel
     */
    public function conferir(string $arquivo): array
    {
        $feitoEm = '';
        $banco = '';
        $tabela = '';
        $contados = [];
        $totais = null;
        foreach ((new LeitorDeBackup($arquivo, ChaveDeBackup::daConfiguracao($this->config)))->linhas() as $linha) {
            if (array_is_list($linha)) {
                $contados["{$banco}.{$tabela}"]++;
            } elseif (isset($linha['tabela'])) {
                $tabela = (string) $linha['tabela'];
                $contados["{$banco}.{$tabela}"] = 0;
            } else {
                $banco = (string) ($linha['banco'] ?? $banco);
                $feitoEm = (string) ($linha['feito_em'] ?? $feitoEm);
                $totais = $linha['totais'] ?? $totais;
            }
        }
        if ($contados !== $totais) {
            throw new BackupIlegivel('O arquivo não tem tudo o que deveria.');
        }

        return ['feito_em' => $feitoEm, 'registros' => array_sum($contados)];
    }

    /**
     * Só em bancos vazios: restaurar por cima do que está em uso apagaria o que veio depois.
     *
     * @return array{feito_em:string, registros:int}
     * @throws BackupIlegivel
     */
    public function restaurar(string $arquivo): array
    {
        $conferido = $this->conferir($arquivo);
        if ($this->temDados()) {
            throw new \DomainException('Já há dados nestes bancos. Restaure em bancos vazios e depois aponte o sistema para eles.');
        }
        (new Migrator($this->operacional, $this->catalogo->migrations(), $this->relogio))->run();
        $this->trilha->garantirEsquema();

        // Primeiro tudo nos dois, depois confirma: uma falha no meio não deixa um restaurado e o outro não.
        $this->operacional->db()->transactional(function () use ($arquivo): void {
            $this->auditoria->db()->transactional(function () use ($arquivo): void {
                $this->preencher($arquivo);
            });
        });
        $this->events->dispatch(new BackupRestaurado(basename($arquivo), $conferido['feito_em']));

        return $conferido;
    }

    private function preencher(string $arquivo): void
    {
        $tabelas = [];
        $versoes = [];
        foreach ($this->bancos() as $banco => $conexao) {
            $versoes[$banco] = self::versao($conexao->db());
            $tabelas[$banco] = (new Esquema($conexao->db()))->tabelasEmOrdem();
            foreach (array_reverse(array_keys($tabelas[$banco])) as $tabela) {
                $conexao->db()->executeStatement('DELETE FROM ' . $conexao->db()->quoteSingleIdentifier($tabela));
            }
        }

        $conexao = $this->operacional;
        $banco = '';
        $tabela = '';
        $colunas = [];
        $tipos = [];
        foreach ((new LeitorDeBackup($arquivo, ChaveDeBackup::daConfiguracao($this->config)))->linhas() as $linha) {
            if (isset($linha['banco'])) {
                $banco = (string) $linha['banco'];
                $conexao = $this->bancos()[$banco] ?? throw new BackupIlegivel('O backup tem um banco desconhecido.');
                if (($linha['versao'] ?? null) !== $versoes[$banco]) {
                    throw new \DomainException('Este backup é de outra versão do sistema. Instale a versão em que ele foi feito, restaure e só depois atualize.');
                }
            } elseif (isset($linha['tabela'], $linha['colunas'])) {
                $tabela = (string) $linha['tabela'];
                /** @var list<string> $colunas */
                $colunas = $linha['colunas'];
                $tipos = array_fill_keys($tabelas[$banco][$tabela]['logicas'] ?? [], ParameterType::BOOLEAN);
            } elseif (array_is_list($linha)) {
                $valores = array_combine($colunas, $linha);
                foreach (array_keys($tipos) as $logica) {
                    $valores[$logica] = $valores[$logica] === null ? null : (bool) $valores[$logica];
                }
                $conexao->db()->insert($tabela, $valores, $tipos);
            }
        }

        foreach ($this->bancos() as $nome => $restaurado) {
            foreach ($tabelas[$nome] as $tabelaRestaurada => $dela) {
                if ($dela['numerada']) {
                    $restaurado->continuarNumeracao($tabelaRestaurada);
                }
            }
        }
    }

    private static function copiar(DbalConnection $db, EscritorDeBackup $escritor, string $tabela): int
    {
        $linhas = 0;
        foreach ($db->iterateAssociative('SELECT * FROM ' . $db->quoteSingleIdentifier($tabela)) as $linha) {
            if ($linhas++ === 0) {
                $escritor->linha(['tabela' => $tabela, 'colunas' => array_keys($linha)]);
            }
            $escritor->linha(array_values($linha));
        }
        if ($linhas === 0) {
            $escritor->linha(['tabela' => $tabela, 'colunas' => []]);
        }

        return $linhas;
    }

    /**
     * @return list<string> migrations aplicadas
     */
    private static function versao(DbalConnection $db): array
    {
        $aplicadas = array_map(strval(...), $db->fetchFirstColumn('SELECT arquivo FROM migrations'));
        sort($aplicadas); // aqui, e não no banco: cada um ordena de um jeito

        return $aplicadas;
    }

    private function temDados(): bool
    {
        $esquema = new Esquema($this->operacional->db());
        $trilha = new Esquema($this->auditoria->db());

        return ($esquema->existe('usuarios') && (int) $this->operacional->db()->fetchOne('SELECT COUNT(*) FROM usuarios') > 0)
            || ($trilha->existe('registros_auditoria') && (int) $this->auditoria->db()->fetchOne('SELECT COUNT(*) FROM registros_auditoria') > 0);
    }

    /**
     * @return array<string,Connection>
     */
    private function bancos(): array
    {
        return ['operacional' => $this->operacional, 'auditoria' => $this->auditoria];
    }
}
