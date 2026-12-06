<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'db:migrate', description: 'Aplica as migrations pendentes.')]
final class DbMigrateCommand extends Command
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Config $config,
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

        return Command::SUCCESS;
    }
}
