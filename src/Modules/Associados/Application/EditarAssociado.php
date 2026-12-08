<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoAtualizado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Clube\Modules\Associados\Domain\Dependente;
use Clube\Modules\Associados\Domain\SituacaoAssociado;
use Clube\Shared\Cpf;
use Clube\Shared\Email;
use Clube\Shared\NomeDePessoa;
use Clube\Shared\Telefone;

/**
 * Caso de uso: editar um associado existente. Valida, persiste e anuncia o fato.
 */
final class EditarAssociado
{
    public function __construct(
        private readonly AssociadoRepository $associados,
        private readonly CategoriaRepository $categorias,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(int $id, AtualizacaoAssociado $dados): void
    {
        $existente = $this->associados->porId($id);
        if ($existente === null) {
            throw new \DomainException('Associado não encontrado.');
        }

        $cpf = new Cpf($dados->cpf); // lança se inválido

        if ($this->associados->existeCpf($cpf->valor(), $id)) {
            throw new \DomainException('Já existe outro associado com este CPF.');
        }

        $associado = new Associado(
            id: $id,
            nome: (new NomeDePessoa($dados->nome))->valor(),
            cpf: $cpf,
            email: Email::opcional($dados->email)?->valor(),
            telefone: Telefone::opcional($dados->telefone)?->valor(),
            categoriaId: $dados->categoriaId,
            situacao: SituacaoAssociado::tryFrom($dados->situacao)
                ?? throw new \DomainException('Situação de associado inválida.'),
            // Consentimento LGPD é preservado na edição (não se re-consente ao editar).
            consentimentoEm: $existente->consentimentoEm(),
        );

        foreach ($dados->dependentes as $dependente) {
            $nome = trim($dependente['nome']);
            if ($nome === '') {
                continue;
            }
            $associado->adicionarDependente(new Dependente(
                id: null,
                nome: $nome,
                parentesco: $dependente['parentesco'] ?? null,
                nascimento: $dependente['nascimento'] ?? null,
            ));
        }

        $this->associados->salvar($associado);

        $antes = $existente->paraAuditoria($this->categoria($existente));
        $depois = $associado->paraAuditoria($this->categoria($associado));
        if ($antes === $depois && $cpf->valor() !== $existente->cpf()->valor()) {
            $depois['CPF'] .= ' (corrigido nos dígitos ocultos)';
        }
        if ($antes !== $depois) {
            $this->events->dispatch(new AssociadoAtualizado($id, $associado->nome(), $cpf->mascarado(), $antes, $depois));
        }
    }

    private function categoria(Associado $associado): ?string
    {
        $id = $associado->categoriaId();

        return $id === null ? null : $this->categorias->porId($id)?->nome;
    }
}
