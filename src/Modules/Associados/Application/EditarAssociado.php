<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoAtualizado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\Cpf;
use Clube\Modules\Associados\Domain\Dependente;
use Clube\Modules\Associados\Domain\SituacaoAssociado;

/**
 * Caso de uso: editar um associado existente. Valida, persiste e anuncia o fato.
 */
final class EditarAssociado
{
    public function __construct(
        private readonly AssociadoRepository $associados,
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
            nome: $dados->nome,
            cpf: $cpf,
            email: $dados->email,
            telefone: $dados->telefone,
            categoriaId: $dados->categoriaId,
            situacao: SituacaoAssociado::from($dados->situacao),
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

        $this->events->dispatch(new AssociadoAtualizado($id, $associado->nome(), $cpf->valor()));
    }
}
