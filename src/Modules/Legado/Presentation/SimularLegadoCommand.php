<?php

declare(strict_types=1);

namespace Clube\Modules\Legado\Presentation;

use Clube\Modules\Legado\Infrastructure\FabricaDaFonte;
use Clube\Shared\Cpf;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Muda o que o simulador do sistema em Delphi responde, para ver as telas em cada caso.
 */
#[AsCommand(name: 'legado:simular', description: 'Muda a resposta do simulador de mensalidades (só em desenvolvimento).')]
final class SimularLegadoCommand extends Command
{
    private const array ACOES = ['fora-do-ar', 'no-ar', 'em-dia', 'em-atraso'];

    public function __construct(private readonly FabricaDaFonte $fabrica)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('acao', InputArgument::REQUIRED, implode(', ', self::ACOES))
            ->addArgument('cpf', InputArgument::OPTIONAL, 'De quem, para em-dia e em-atraso')
            ->setHelp('Exemplo: php bin/console legado:simular em-atraso 529.982.247-25. Depois, rode tarefas:rodar ou toque em "Conferir agora" na ficha.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $simulador = $this->fabrica->simulador();
        if ($simulador === null) {
            $output->writeln('<error>O simulador não está em uso. Ponha LEGADO_FONTE=simulada, com APP_ENV=local.</error>');

            return Command::FAILURE;
        }

        $acao = (string) $input->getArgument('acao');
        if (!in_array($acao, self::ACOES, true)) {
            $output->writeln('<error>Use uma destas ações: ' . implode(', ', self::ACOES) . '.</error>');

            return Command::FAILURE;
        }

        if ($acao === 'fora-do-ar' || $acao === 'no-ar') {
            $simulador->porNoAr($acao === 'no-ar');
        } else {
            try {
                $cpf = new Cpf((string) $input->getArgument('cpf'));
            } catch (\InvalidArgumentException $e) {
                $output->writeln('<error>' . $e->getMessage() . '</error>');

                return Command::FAILURE;
            }
            $simulador->trocar($cpf->valor(), $acao === 'em-dia'
                ? ['SITUACAO' => 'D', 'ABERTO_DESDE' => null]
                : ['SITUACAO' => 'A', 'ABERTO_DESDE' => date('Y-m-d', (int) strtotime('-40 days'))]);
        }
        $output->writeln('<info>Simulador: ' . $acao . '.</info>');

        return Command::SUCCESS;
    }
}
