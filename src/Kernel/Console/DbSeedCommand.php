<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Database\Seeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'db:seed', description: 'Popula dados iniciais (admin, papéis, permissões, categorias).')]
final class DbSeedCommand extends Command
{
    public function __construct(private readonly Seeder $seeder)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach ($this->seeder->run() as $mensagem) {
            $output->writeln($mensagem);
        }

        return Command::SUCCESS;
    }
}
