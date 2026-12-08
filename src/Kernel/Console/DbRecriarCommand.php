<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Esquema;
use Doctrine\DBAL\Connection as DbalConnection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Apaga TODAS as tabelas do banco operacional, para recomeçar do zero. Recusa-se a
 * rodar fora do desenvolvimento e nunca toca no banco de auditoria.
 */
#[AsCommand(name: 'db:recriar', description: 'Apaga as tabelas do banco de desenvolvimento (nunca em produção).')]
final class DbRecriarCommand extends Command
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Config $config,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!in_array($this->config->get('app.env', 'production'), ['local', 'testing'], true)) {
            $output->writeln('<error>Recusado: este comando apaga os dados e só roda com APP_ENV=local ou testing.</error>');

            return Command::FAILURE;
        }

        $this->connection->alterarEstrutura(static function (DbalConnection $db): void {
            $esquema = new Esquema($db);
            foreach ($esquema->tabelas() as $tabela) {
                $esquema->remover($tabela);
            }
            $esquema->aplicar();
        });
        $output->writeln('Tabelas apagadas. Para recriá-las com os dados de demonstração: <info>composer preparar</info>');

        return Command::SUCCESS;
    }
}
