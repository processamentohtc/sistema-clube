<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Backup\Backup;
use Clube\Kernel\Backup\PastaDeBackups;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'backup:fazer', description: 'Copia os dois bancos para um arquivo cifrado e confere a cópia.')]
final class BackupFazerCommand extends Command
{
    public function __construct(
        private readonly Backup $backup,
        private readonly PastaDeBackups $pasta,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('pasta', null, InputOption::VALUE_REQUIRED, 'Onde gravar; sem isso, vale BACKUP_PASTA');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pasta = (string) ($input->getOption('pasta') ?? $this->pasta->caminho());
        if ($pasta === '') {
            $output->writeln('<error>Diga onde gravar: --pasta=... ou BACKUP_PASTA no .env.</error>');

            return Command::FAILURE;
        }
        try {
            $arquivo = $this->backup->fazer($pasta);
        } catch (\RuntimeException | \InvalidArgumentException $e) {
            $output->writeln('<error>' . OutputFormatter::escape($e->getMessage()) . '</error>');

            return Command::FAILURE;
        }
        $output->writeln('<info>Backup feito e conferido:</info> ' . OutputFormatter::escape($arquivo));

        return Command::SUCCESS;
    }
}
