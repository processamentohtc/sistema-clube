<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Auth\TokenAuth;
use Clube\Kernel\Database\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Emite um token Bearer de API para um usuário. O valor é mostrado UMA vez —
 * o sistema guarda só o hash. Use em `Authorization: Bearer <token>`.
 */
#[AsCommand(name: 'api:token', description: 'Gera um token de API (Bearer) para um usuário.')]
final class ApiTokenCommand extends Command
{
    public function __construct(
        private readonly Connection $connection,
        private readonly TokenAuth $tokens,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'E-mail do usuário dono do token.');
        $this->addArgument('nome', InputArgument::OPTIONAL, 'Rótulo do token (ex.: "Integração financeiro").', 'Token de API');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = (string) $input->getArgument('email');
        $nome = (string) $input->getArgument('nome');

        $stmt = $this->connection->pdo()->prepare('SELECT id FROM usuarios WHERE email = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$email]);
        $id = $stmt->fetchColumn();

        if ($id === false) {
            $output->writeln(sprintf('<error>Usuário não encontrado (ou inativo): %s</error>', $email));

            return Command::FAILURE;
        }

        $token = $this->tokens->gerar((int) $id, $nome);

        $output->writeln(sprintf('<info>Token gerado para %s (%s).</info>', $email, $nome));
        $output->writeln('Guarde-o agora — ele não será mostrado de novo:');
        $output->writeln('');
        $output->writeln('  ' . $token);
        $output->writeln('');
        $output->writeln('Use em: <comment>Authorization: Bearer ' . $token . '</comment>');

        return Command::SUCCESS;
    }
}
