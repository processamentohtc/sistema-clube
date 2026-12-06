<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Application;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoCadastrado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\Cpf;
use Clube\Modules\Associados\Domain\Dependente;
use Clube\Modules\Associados\Domain\SituacaoAssociado;

/**
 * Caso de uso: cadastrar um associado. Valida, persiste e anuncia o fato.
 */
final class CadastrarAssociado
{
    public function __construct(
        private readonly AssociadoRepository $associados,
        private readonly EventDispatcher $events,
    ) {
    }

    public function executar(NovoAssociado $dados): int
    {
        $cpf = new Cpf($dados->cpf); // lança se inválido

        if (!$dados->consentimentoLgpd) {
            throw new \DomainException('É necessário aceitar a Política de Privacidade para concluir o cadastro.');
        }

        if ($this->associados->existeCpf($cpf->valor())) {
            throw new \DomainException('Já existe um associado com este CPF.');
        }

        $associado = new Associado(
            id: null,
            nome: $dados->nome,
            cpf: $cpf,
            email: $dados->email,
            telefone: $dados->telefone,
            categoriaId: $dados->categoriaId,
            situacao: SituacaoAssociado::Ativo,
            consentimentoEm: (new \DateTimeImmutable('now'))->format(DATE_ATOM),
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

        $id = $this->associados->salvar($associado);

        $this->events->dispatch(new AssociadoCadastrado($id, $associado->nome(), $cpf->valor()));

        return $id;
    }
}
