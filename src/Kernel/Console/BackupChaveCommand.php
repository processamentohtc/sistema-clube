<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Backup\ChaveDeBackup;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'backup:chave', description: 'Cria uma chave para cifrar os backups.')]
final class BackupChaveCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Ponha esta linha no .env do servidor:');
        $output->writeln('  BACKUP_CHAVE=' . ChaveDeBackup::nova());
        $output->writeln('');
        $output->writeln('<comment>Guarde-a também fora do servidor, em local seguro. Sem ela, nenhum backup pode ser aberto.</comment>');
        $output->writeln('<comment>Trocar a chave não afeta os backups antigos: eles continuam abrindo só com a antiga.</comment>');

        return Command::SUCCESS;
    }
}
