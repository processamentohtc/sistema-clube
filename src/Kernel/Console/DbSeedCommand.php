<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Database\Seeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'db:seed', description: 'Cria os dados de demonstração (só em desenvolvimento).')]
final class DbSeedCommand extends Command
{
    public function __construct(private readonly Seeder $seeder)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            foreach ($this->seeder->run() as $mensagem) {
                $output->writeln($mensagem);
            }
        } catch (\RuntimeException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
