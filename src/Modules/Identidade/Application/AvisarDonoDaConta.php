<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Correio\Carta;
use Clube\Kernel\Correio\Correio;
use Clube\Kernel\Support\DataPorExtenso;
use Clube\Kernel\Tarefas\Fila;
use Clube\Kernel\Tarefas\Tarefa;
use Clube\Modules\Identidade\Domain\AdministradorMudou;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\LinkDeSenhaGerado;
use Clube\Modules\Identidade\Domain\SenhaAlterada;
use Clube\Modules\Identidade\Domain\SenhaCriadaPorLink;
use Clube\Modules\Identidade\Domain\UsuarioAlterado;
use Psr\Clock\ClockInterface;

/**
 * Conta à pessoa o que mudou no acesso dela. É o que denuncia quem usa a permissão, ou a conta de
 * outro, para o que não deve (ADR 0019).
 */
final class AvisarDonoDaConta implements Tarefa
{
    public const string NOME = 'identidade.avisar';

    private const array AVISOS = [
        'link' => ['Um link para criar a sua senha foi gerado', 'Alguém da equipe do clube gerou um link com que se cria uma senha nova para a sua conta.'],
        'senha' => ['A sua senha foi trocada', 'A senha da sua conta foi trocada.'],
        'email' => ['O e-mail da sua conta mudou', 'O e-mail com que você entra no sistema foi trocado por outro. Este endereço não serve mais para entrar.'],
        'acesso' => ['O seu acesso mudou', 'A equipe do clube mudou o que você pode fazer no sistema.'],
    ];

    public function __construct(
        private readonly Fila $fila,
        private readonly Contas $contas,
        private readonly Correio $correio,
        private readonly DataPorExtenso $datas,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function ao(LinkDeSenhaGerado|SenhaAlterada|SenhaCriadaPorLink|UsuarioAlterado|AdministradorMudou $fato): void
    {
        $avisos = match (true) {
            $fato instanceof LinkDeSenhaGerado => $fato->porEmail ? [] : ['link' => null], // o próprio link já chega a ela
            $fato instanceof UsuarioAlterado => $this->doQueMudou($fato),
            $fato instanceof AdministradorMudou => ['acesso' => null],
            default => ['senha' => null],
        };
        foreach ($avisos as $qual => $para) {
            $this->fila->acrescentar(self::NOME, [
                'usuario' => $fato->usuarioId,
                'qual' => $qual,
                'quando' => $this->relogio->now()->format(DATE_ATOM),
            ] + ($para === null ? [] : ['para' => $para]));
        }
    }

    public function titulo(): string
    {
        return 'Avisar por e-mail que a conta de alguém mudou';
    }

    public function executar(array $dados): void
    {
        $id = is_int($dados['usuario'] ?? null) ? $dados['usuario'] : 0;
        $aviso = self::AVISOS[is_string($dados['qual'] ?? null) ? $dados['qual'] : ''] ?? null;
        $nome = $this->contas->nome($id);
        $para = is_string($dados['para'] ?? null) ? $dados['para'] : $this->contas->email($id);
        if ($aviso === null || $nome === null || $para === null) {
            return;
        }

        $this->correio->enviar(new Carta($para, $aviso[0], $nome, [
            $aviso[1],
            'Aconteceu ' . $this->datas->quando(new \DateTimeImmutable((string) ($dados['quando'] ?? 'now'))) . '.',
            'Se você já sabia, não precisa fazer nada. Se não sabia, fale com a secretaria do clube o quanto antes.',
        ]));
    }

    /**
     * @return array<string,?string> aviso => endereço, se não for o atual
     */
    private function doQueMudou(UsuarioAlterado $fato): array
    {
        $avisos = [];
        if (($fato->antes['E-mail'] ?? null) !== ($fato->depois['E-mail'] ?? null)) {
            $avisos['email'] = $fato->antes['E-mail'] ?? null; // ao antigo: é a ele que a dona da conta tem acesso
        }
        if (($fato->antes['Papéis'] ?? null) !== ($fato->depois['Papéis'] ?? null)) {
            $avisos['acesso'] = null;
        }

        return $avisos;
    }
}
