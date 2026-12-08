<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Modules\Identidade\Application\CriarAdministrador;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Pergunta os dados em vez de recebê-los na linha: a senha não fica no histórico do terminal.
 */
#[AsCommand(name: 'conta:administrador', description: 'Cria uma conta de administrador (a primeira de uma instalação).')]
final class CriarAdministradorCommand extends Command
{
    public function __construct(private readonly CriarAdministrador $criar)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $tela = new SymfonyStyle($input, $output);
        $nome = (string) $tela->ask('Nome da pessoa');
        $email = (string) $tela->ask('E-mail para entrar');
        $senha = (string) $tela->askHidden('Senha (não aparece enquanto você digita)');
        if ($senha !== (string) $tela->askHidden('Repita a senha')) {
            $tela->error('As senhas não são iguais.');

            return Command::FAILURE;
        }

        try {
            $this->criar->executar($nome, $email, $senha);
        } catch (\DomainException | \InvalidArgumentException $e) {
            $tela->error($e->getMessage());

            return Command::FAILURE;
        }
        $tela->success('Conta criada. Entre pela tela do sistema.');

        return Command::SUCCESS;
    }
}
