<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Module\Catalogo;
use Clube\Kernel\Rbac\Papel;
use Clube\Modules\Identidade\Domain\PapelAlterado;
use Clube\Modules\Identidade\Domain\PapelDeAcesso;
use Clube\Modules\Identidade\Domain\PapelExcluido;
use Clube\Modules\Identidade\Domain\PapelRepository;

/**
 * Caso de uso: criar um papel ou mudar o que ele permite.
 */
final class SalvarPapel
{
    public function __construct(
        private readonly PapelRepository $papeis,
        private readonly Autoridade $autoridade,
        private readonly Catalogo $catalogo,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * @param list<string> $permissoes
     * @return int o id
     */
    public function executar(int $atorId, ?int $id, string $nome, ?string $descricao, array $permissoes): int
    {
        $antes = $id === null ? null : $this->papeis->porId($id);
        if ($id !== null && $antes === null) {
            throw new \DomainException('Não encontramos este papel.');
        }

        $depois = new PapelDeAcesso($id, $nome, $descricao, $permissoes);
        if ($antes !== null && Papel::tryFrom($antes->nome) !== null && $depois->nome !== $antes->nome) {
            throw new \DomainException(sprintf('O papel "%s" faz parte do sistema e não muda de nome.', $antes->nome));
        }
        if ($this->papeis->nomeEmUso($depois->nome, $id)) {
            throw new \DomainException('Já existe um papel com este nome.');
        }
        // Tanto o que o papel já permite quanto o que passará a permitir.
        $this->autoridade->exigirPermissoes($atorId, [...($antes === null ? [] : $antes->permissoes), ...$depois->permissoes]);

        $salvo = $this->papeis->salvar($depois);
        $this->events->dispatch(new PapelAlterado(
            $salvo,
            $depois->nome,
            $antes === null,
            $this->comoSeLe(array_diff($depois->permissoes, $antes === null ? [] : $antes->permissoes)),
            $this->comoSeLe(array_diff($antes === null ? [] : $antes->permissoes, $depois->permissoes)),
            $antes === null ? [] : $this->paraAuditoria($antes),
            $this->paraAuditoria($depois),
        ));

        return $salvo;
    }

    public function excluir(int $atorId, int $id): void
    {
        $papel = $this->papeis->porId($id) ?? throw new \DomainException('Não encontramos este papel.');
        if (Papel::tryFrom($papel->nome) !== null) {
            throw new \DomainException(sprintf('O papel "%s" faz parte do sistema e não pode ser excluído.', $papel->nome));
        }
        if ($this->papeis->emUsoPor($id) > 0) {
            throw new \DomainException('Ainda há pessoas com este papel. Retire-o delas antes de excluir.');
        }
        $this->autoridade->exigirPermissoes($atorId, $papel->permissoes);

        $this->papeis->excluir($id);
        $this->events->dispatch(new PapelExcluido($id, $papel->nome));
    }

    /**
     * @return array<string,?string>
     */
    private function paraAuditoria(PapelDeAcesso $papel): array
    {
        return ['Nome' => $papel->nome, 'Para quem é' => $papel->descricao, 'Permite' => implode(', ', $this->comoSeLe($papel->permissoes))];
    }

    /**
     * "Editar setores" em vez de setores.editar.
     *
     * @param array<array-key,string> $permissoes
     * @return list<string>
     */
    private function comoSeLe(array $permissoes): array
    {
        $descricoes = [];
        foreach ($this->catalogo->instalados() as $modulo) {
            foreach ($modulo->permissoes() as $permissao) {
                if (in_array($permissao->nome, $permissoes, true)) {
                    $descricoes[] = $permissao->descricao;
                }
            }
        }

        return $descricoes;
    }
}
