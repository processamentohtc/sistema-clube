<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Tarefas\Trabalhador;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * O único comando a agendar no servidor, a cada minuto. Ele chama as rotinas na hora de cada uma.
 */
#[AsCommand(name: 'tarefas:rodar', description: 'Faz as tarefas automáticas que estão na vez. Agende a cada minuto.')]
final class TarefasRodarCommand extends Command
{
    public function __construct(private readonly Trabalhador $trabalhador)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('segundos', null, InputOption::VALUE_REQUIRED, 'Depois deste tempo, não começa outra tarefa', '50');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $resultado = $this->trabalhador->rodar(max(1, (int) $input->getOption('segundos')));
        $output->writeln(sprintf('Tarefas feitas: %d.', $resultado['feitas']));
        foreach ($resultado['falhas'] as $falha) {
            $output->writeln('<comment>' . \Symfony\Component\Console\Formatter\OutputFormatter::escape($falha) . '</comment>');
        }

        // Falha de uma tarefa é tratada pela fila e mostrada à equipe; aqui, o comando cumpriu o papel dele.
        return Command::SUCCESS;
    }
}
