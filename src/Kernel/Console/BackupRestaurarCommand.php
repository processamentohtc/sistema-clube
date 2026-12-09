<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Audit\ConferenciaDaTrilha;
use Clube\Kernel\Backup\Backup;
use Clube\Kernel\Backup\BackupIlegivel;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'backup:restaurar', description: 'Preenche bancos VAZIOS com os dados de um backup.')]
final class BackupRestaurarCommand extends Command
{
    public function __construct(
        private readonly Backup $backup,
        private readonly ConferenciaDaTrilha $trilha,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('arquivo', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $conferido = $this->backup->restaurar((string) $input->getArgument('arquivo'));
        } catch (BackupIlegivel | \DomainException | \InvalidArgumentException $e) {
            $output->writeln('<error>' . OutputFormatter::escape($e->getMessage()) . '</error>');

            return Command::FAILURE;
        }
        $output->writeln(sprintf('<info>Restaurado.</info> %d registros, como estavam em %s.', $conferido['registros'], $conferido['feito_em']));

        $trilha = $this->trilha->conferir();
        $output->writeln($trilha->integra() ? 'A trilha de auditoria confere.' : '<error>A trilha de auditoria NÃO confere. ' . $trilha->problema . '</error>');

        return $trilha->integra() ? Command::SUCCESS : Command::FAILURE;
    }
}
