<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Ambiente\ConferenciaDoAmbiente;
use Clube\Kernel\Ambiente\Verificacao;
use Clube\Kernel\Ambiente\VerificacoesPelaInternet;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'ambiente:conferir', description: 'Confere se este servidor está pronto e seguro para o uso real.')]
final class AmbienteConferirCommand extends Command
{
    public function __construct(
        private readonly ConferenciaDoAmbiente $conferencia,
        private readonly VerificacoesPelaInternet $internet,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('pela-internet', null, InputOption::VALUE_NONE, 'Abre também o endereço oficial, como um visitante');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $todas = [...$this->conferencia->conferir(), ...($input->getOption('pela-internet') === true ? $this->internet->todas() : [])];
        $erros = 0;
        foreach ($todas as $verificacao) {
            $output->writeln(match ($verificacao->nivel) {
                Verificacao::ERRO => '<error>ERRO   </error> ',
                Verificacao::ATENCAO => '<comment>ATENÇÃO</comment> ',
                default => '<info>certo  </info> ',
            } . OutputFormatter::escape($verificacao->texto));
            $erros += $verificacao->nivel === Verificacao::ERRO ? 1 : 0;
        }

        $output->writeln('');
        $output->writeln($erros === 0
            ? '<info>Pronto para o uso real.</info>'
            : sprintf('<error>Não publique assim: %s.</error>', $erros === 1 ? 'falta corrigir um erro' : "faltam corrigir {$erros} erros"));

        return $erros === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
