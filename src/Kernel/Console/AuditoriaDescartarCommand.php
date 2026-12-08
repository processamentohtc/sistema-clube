<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Audit\GuardaDaTrilha;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Agende uma vez por mês. Só apaga o que venceu, e só se a trilha conferir.
 */
#[AsCommand(name: 'auditoria:descartar', description: 'Apaga os registros da auditoria que passaram do prazo de guarda.')]
final class AuditoriaDescartarCommand extends Command
{
    public function __construct(private readonly GuardaDaTrilha $guarda)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $quantidade = $this->guarda->descartarVencidos();
        } catch (\RuntimeException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $output->writeln($quantidade === 0
            ? sprintf('Nada a descartar: nenhum registro tem mais de %d anos.', $this->guarda->anos())
            : sprintf('%d registros com mais de %d anos descartados.', $quantidade, $this->guarda->anos()));

        return Command::SUCCESS;
    }
}
