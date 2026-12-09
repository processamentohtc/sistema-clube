<?php

declare(strict_types=1);

namespace Clube\Kernel\Console;

use Clube\Kernel\Correio\Carta;
use Clube\Kernel\Correio\Correio;
use Clube\Kernel\Support\EnderecoOficial;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'correio:testar', description: 'Envia um e-mail de teste, para conferir a configuração.')]
final class CorreioTestarCommand extends Command
{
    public function __construct(
        private readonly Correio $correio,
        private readonly EnderecoOficial $endereco,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('para', InputArgument::REQUIRED, 'E-mail que vai receber');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $para = (string) $input->getArgument('para');
        if (filter_var($para, FILTER_VALIDATE_EMAIL) === false) {
            $output->writeln('<error>Informe um e-mail válido.</error>');

            return Command::FAILURE;
        }
        try {
            $this->correio->enviar((new Carta($para, 'Teste de envio', 'equipe', [
                'Este é um teste. Se ele chegou, o envio de e-mails está funcionando.',
                'Confira se não caiu no lixo eletrônico e se o endereço acima abre o sistema.',
            ]))->comLink('Endereço do sistema', $this->endereco->definido() ? $this->endereco->completo('/') : ''));
        } catch (\RuntimeException $e) {
            $output->writeln('<error>' . OutputFormatter::escape($e->getMessage()) . '</error>');

            return Command::FAILURE;
        }
        $output->writeln('<info>O servidor aceitou a mensagem.</info> Confira se ela chegou.');

        return Command::SUCCESS;
    }
}
