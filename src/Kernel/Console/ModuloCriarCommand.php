<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Config\Config;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Cria um módulo completo e funcionando: um cadastro com lista, busca, páginas,
 * formulário, exclusão, permissões, auditoria, testes e documentação.
 */
#[AsCommand(name: 'modulo:criar', description: 'Cria um módulo novo, já no padrão do projeto.')]
final class ModuloCriarCommand extends Command
{
    public function __construct(
        private readonly Config $config,
        private readonly GeradorDeModulo $gerador,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('modulo', InputArgument::REQUIRED, 'Nome no plural, sem acento: Setores, OrdensDeCompra')
            ->addArgument('registro', InputArgument::REQUIRED, 'Nome no singular, sem acento: Setor, OrdemDeCompra')
            ->addOption('plural', null, InputOption::VALUE_REQUIRED, 'Como se lê nas telas, com acento: "reuniões"')
            ->addOption('singular', null, InputOption::VALUE_REQUIRED, 'Como se lê nas telas, com acento: "reunião"')
            ->addOption('feminino', null, InputOption::VALUE_NONE, 'Para "nova quadra" em vez de "novo quadra"')
            ->addOption('icone', null, InputOption::VALUE_REQUIRED, 'Ícone do menu (nomes em public/assets/vendor/versoes.json)', 'modulo')
            ->setHelp('Exemplo: php bin/console modulo:criar Quadras Quadra --feminino');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!in_array($this->config->get('app.env', 'production'), ['local', 'testing'], true)) {
            $output->writeln('<error>Recusado: módulos são criados em desenvolvimento (APP_ENV=local).</error>');

            return Command::FAILURE;
        }

        $modulo = (string) $input->getArgument('modulo');
        $registro = (string) $input->getArgument('registro');
        try {
            $criados = $this->gerador->gerar(
                $this->config->basePath,
                $modulo,
                $registro,
                (string) ($input->getOption('plural') ?? GeradorDeModulo::separar($modulo)),
                (string) ($input->getOption('singular') ?? GeradorDeModulo::separar($registro)),
                (bool) $input->getOption('feminino'),
                (string) $input->getOption('icone'),
            );
        } catch (\InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }

        foreach ($criados as $arquivo) {
            $output->writeln('<info>criado:</info> ' . $arquivo);
        }
        $output->writeln([
            '<info>ligado em:</info> config/modulos.php',
            '',
            'Próximos passos:',
            '  composer dump-autoload',
            '  php bin/console db:migrate   (cria a tabela e as permissões)',
            '  composer verificar',
            '',
            'Depois, siga framework-docs/criar-um-modulo.md para pôr as regras do seu caso.',
        ]);

        return Command::SUCCESS;
    }
}
