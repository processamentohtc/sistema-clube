<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Database\Transacao;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\AdministradorCriado;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\ProtetorDeSenha;
use Clube\Modules\Identidade\Domain\SenhaNova;
use Clube\Shared\Email;
use Clube\Shared\NomeDePessoa;

/**
 * Caso de uso: criar a primeira conta de uma instalação, que não tem por onde entrar.
 */
final class CriarAdministrador
{
    public function __construct(
        private readonly Contas $contas,
        private readonly Credenciais $credenciais,
        private readonly ProtetorDeSenha $protetor,
        private readonly Transacao $transacao,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(string $nome, string $email, #[\SensitiveParameter] string $senha): void
    {
        $nome = (new NomeDePessoa($nome))->valor();
        $email = (new Email($email))->valor();
        $nova = new SenhaNova($senha);
        $nova->recusarSeContem([$nome, $email]);
        if ($this->contas->emailEmUso($email)) {
            throw new \DomainException('Já existe uma conta com este e-mail.');
        }

        $this->transacao->executar(function () use ($nome, $email, $nova): void {
            $id = $this->contas->criarAdministrador($nome, $email);
            $this->credenciais->definir($id, $this->protetor->meio(), $this->protetor->proteger($nova->valor));
        });
        $this->events->dispatch(new AdministradorCriado($nome));
    }
}
