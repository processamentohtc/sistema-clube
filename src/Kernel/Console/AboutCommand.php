<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Module\ModuleManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Comando de diagnóstico: mostra o sistema e os módulos ativos.
 */
#[AsCommand(name: 'app:sobre', description: 'Mostra informações do sistema e os módulos ativos.')]
final class AboutCommand extends Command
{
    public function __construct(
        private readonly Config $config,
        private readonly ModuleManager $modules,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(sprintf(
            '<info>%s</info> — ambiente: %s (debug: %s)',
            (string) $this->config->get('app.name'),
            (string) $this->config->get('app.env'),
            $this->config->get('app.debug') ? 'sim' : 'não',
        ));

        $ligados = $this->modules->ligados();
        $output->writeln('Módulos ligados: ' . ($ligados !== [] ? implode(', ', $ligados) : '(nenhum)'));

        return Command::SUCCESS;
    }
}
