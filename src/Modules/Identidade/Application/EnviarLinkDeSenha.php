<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Correio\Carta;
use Clube\Kernel\Correio\Correio;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Support\EnderecoOficial;
use Clube\Kernel\Tarefas\Tarefa;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\LinksDeSenha;
use Clube\Modules\Identidade\Domain\SenhaNovaPedida;
use Psr\Clock\ClockInterface;

/**
 * Cria o link na hora de enviar: ele nunca passa pela fila, e o banco continua só com o resumo.
 * Se repetir, vale o último enviado.
 *
 * Dados: 'usuario' (a equipe mandou) ou 'email' (a pessoa esqueceu a senha).
 */
final class EnviarLinkDeSenha implements Tarefa
{
    public const string NOME = 'identidade.enviar_link';

    /** Curto: quem pediu está esperando a mensagem. */
    private const int HORAS_DE_QUEM_ESQUECEU = 1;

    public function __construct(
        private readonly Contas $contas,
        private readonly LinksDeSenha $links,
        private readonly Correio $correio,
        private readonly EnderecoOficial $endereco,
        private readonly EventDispatcher $events,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function titulo(): string
    {
        return 'Enviar por e-mail o link para criar a senha';
    }

    public function executar(array $dados): void
    {
        $esqueceu = is_string($dados['email'] ?? null);
        $id = $esqueceu ? $this->contas->idPorEmail($dados['email']) : (is_int($dados['usuario'] ?? null) ? $dados['usuario'] : null);
        $nome = $id === null ? null : $this->contas->nome($id);
        $email = $id === null ? null : $this->contas->email($id);
        if ($id === null || $nome === null || $email === null) {
            return; // conta que não existe ou foi desativada: não há a quem escrever
        }

        $horas = $esqueceu ? self::HORAS_DE_QUEM_ESQUECEU : GerarLinkDeSenha::HORAS;
        $codigo = $this->links->criar($id, $this->relogio->now()->modify("+{$horas} hours"));
        $validade = $horas === 1 ? 'uma hora' : $horas . ' horas';
        $carta = $esqueceu
            ? new Carta($email, 'Crie uma senha nova', $nome, [
                'Alguém, provavelmente você, disse na tela de entrar que esqueceu a senha. Para criar outra, abra o endereço abaixo.',
                "Ele vale por {$validade} e uma vez só.",
                'Se não foi você, ignore esta mensagem: a sua senha continua a mesma. Não encaminhe este e-mail a ninguém, nem ao clube.',
            ])
            : new Carta($email, 'Crie a sua senha', $nome, [
                'O clube preparou o seu acesso ao sistema. Para entrar, crie a sua senha no endereço abaixo.',
                "Ele vale por {$validade} e uma vez só. Você entra com este e-mail e a senha que criar.",
                'Não encaminhe esta mensagem: quem abrir o endereço entra no seu lugar. O clube nunca pede a sua senha.',
            ]);
        $this->correio->enviar($carta->comLink('Criar a senha', $this->endereco->completo('/senha/' . $codigo)));

        if ($esqueceu) {
            $this->events->dispatch(new SenhaNovaPedida($id, $nome));
        }
    }
}
