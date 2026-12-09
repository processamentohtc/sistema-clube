<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Backup\Backup;
use Clube\Kernel\Backup\BackupIlegivel;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'backup:conferir', description: 'Confere se um arquivo de backup está inteiro e abre com a chave atual.')]
final class BackupConferirCommand extends Command
{
    public function __construct(private readonly Backup $backup)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('arquivo', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $conferido = $this->backup->conferir((string) $input->getArgument('arquivo'));
        } catch (BackupIlegivel | \InvalidArgumentException $e) {
            $output->writeln('<error>' . OutputFormatter::escape($e->getMessage()) . '</error>');

            return Command::FAILURE;
        }
        $output->writeln(sprintf('<info>Arquivo íntegro.</info> Feito em %s, com %d registros.', $conferido['feito_em'], $conferido['registros']));

        return Command::SUCCESS;
    }
}
