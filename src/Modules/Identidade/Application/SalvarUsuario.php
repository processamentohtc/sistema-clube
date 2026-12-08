<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioAlterado;
use Clube\Modules\Identidade\Domain\UsuarioCriado;
use Clube\Modules\Identidade\Domain\UsuarioRepository;

/**
 * Caso de uso: criar uma conta da equipe ou alterar qualquer conta (nome, e-mail e papéis).
 * Não trata de senha, de administrador nem de situação: cada um tem o próprio caminho.
 */
final class SalvarUsuario
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly PapelRepository $papeis,
        private readonly Autoridade $autoridade,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param int $atorId quem está fazendo
     * @param int|null $id nulo para criar
     * @param list<int> $papeis
     * @return int o id
     */
    public function executar(int $atorId, ?int $id, string $nome, string $email, array $papeis): int
    {
        $antes = $id === null ? null : $this->usuarios->porId($id);
        if ($id !== null && $antes === null) {
            throw new \DomainException('Não encontramos esta conta.');
        }
        if ($antes !== null) {
            $this->autoridade->exigirSobre($atorId, $antes);
        }

        sort($papeis);
        $depois = new Usuario(
            $id,
            $nome,
            $email,
            $antes->administrador ?? false,
            $antes?->associadoId,
            $antes->ativo ?? true,
            $papeis,
        );
        $mudouPapeis = $depois->papeis !== ($antes->papeis ?? []);
        if ($mudouPapeis && $id === $atorId) {
            throw new \DomainException('Você não pode mudar os próprios papéis. Peça a outra pessoa.');
        }
        $nomes = [];
        foreach ($depois->papeis as $papelId) {
            $papel = $this->papeis->porId($papelId) ?? throw new \DomainException('Um dos papéis escolhidos não existe mais.');
            $this->autoridade->exigirPermissoes($atorId, $papel->permissoes);
            $nomes[] = $papel->nome;
        }
        if ($this->usuarios->emailEmUso($depois->email, $id)) {
            throw new \DomainException('Já existe uma conta com este e-mail.');
        }

        $salvo = $this->usuarios->salvar($depois);
        if ($antes === null) {
            $this->events->dispatch(new UsuarioCriado(
                $salvo,
                $depois->nome,
                'equipe, com ' . ($nomes === [] ? 'nenhum papel' : implode(', ', $nomes)),
            ));

            return $salvo;
        }

        [$era, $ficou] = [$this->paraAuditoria($antes), $this->paraAuditoria($depois)];
        if ($era !== $ficou) {
            $this->events->dispatch(new UsuarioAlterado($salvo, $depois->nome, $era, $ficou));
        }

        return $salvo;
    }

    /**
     * @return array<string,?string>
     */
    private function paraAuditoria(Usuario $usuario): array
    {
        $papeis = array_map(fn (int $id): string => $this->papeis->porId($id)->nome ?? 'papel excluído', $usuario->papeis);

        return ['Nome' => $usuario->nome, 'E-mail' => $usuario->email, 'Papéis' => implode(', ', $papeis)];
    }
}
