<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Audit\AuditStore;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Module\Catalogo;
use Clube\Kernel\Rbac\PermissoesDosModulos;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'db:migrate', description: 'Aplica as migrations e cria as permissões dos módulos instalados.')]
final class DbMigrateCommand extends Command
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Catalogo $catalogo,
        private readonly PermissoesDosModulos $permissoes,
        private readonly AuditStore $auditStore,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $migrator = new Migrator($this->connection, $this->catalogo->migrations());
        $aplicadas = $migrator->run();

        if ($aplicadas === []) {
            $output->writeln('Nenhuma migration pendente.');
        } else {
            foreach ($aplicadas as $nome) {
                $output->writeln('<info>aplicada:</info> ' . $nome);
            }
        }

        foreach ($this->permissoes->sincronizar() as $nome) {
            $output->writeln('<info>permissão criada:</info> ' . $nome);
        }

        // Banco de auditoria (separado): garante o esquema append-only.
        $this->auditStore->garantirEsquema();
        $output->writeln('<info>auditoria:</info> esquema do banco separado garantido.');

        return Command::SUCCESS;
    }
}
