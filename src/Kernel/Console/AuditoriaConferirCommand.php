<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Audit\ConferenciaDaTrilha;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Agende uma vez por dia. Termina com erro se a trilha não conferir, para o agendador avisar.
 */
#[AsCommand(name: 'auditoria:conferir', description: 'Confere se algum registro da auditoria foi alterado ou apagado fora do sistema.')]
final class AuditoriaConferirCommand extends Command
{
    public function __construct(private readonly ConferenciaDaTrilha $conferencia)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $resultado = $this->conferencia->conferir();
        if (!$resultado->integra()) {
            $output->writeln('<error>A TRILHA NÃO CONFERE. ' . $resultado->problema . '</error>');

            return Command::FAILURE;
        }

        $output->writeln(sprintf('<info>Trilha íntegra.</info> %d registros conferidos, até o número %d.', $resultado->conferidos, $resultado->ateNumero));
        $output->writeln('Guarde esta linha fora do servidor, para comparar depois:');
        $output->writeln(sprintf('  %s  nº %d  %s', $resultado->feitaEm->format('d/m/Y H:i'), $resultado->ateNumero, $resultado->resumo));

        return Command::SUCCESS;
    }
}
