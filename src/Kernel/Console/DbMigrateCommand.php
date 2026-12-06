<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Audit\AuditStore;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'db:migrate', description: 'Aplica as migrations pendentes (operacional + banco de auditoria).')]
final class DbMigrateCommand extends Command
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Config $config,
        private readonly AuditStore $auditStore,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $migrator = new Migrator($this->connection, $this->config->basePath . '/database/migrations');
        $aplicadas = $migrator->run();

        if ($aplicadas === []) {
            $output->writeln('Nenhuma migration pendente.');
        } else {
            foreach ($aplicadas as $nome) {
                $output->writeln('<info>aplicada:</info> ' . $nome);
            }
        }

        // Banco de auditoria (separado): garante o esquema append-only.
        $this->auditStore->garantirEsquema();
        $output->writeln('<info>auditoria:</info> esquema do banco separado garantido.');

        return Command::SUCCESS;
    }
}
