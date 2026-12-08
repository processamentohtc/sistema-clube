<?php

declare(strict_types=1);

namespace Clube\Modules\Associados\Infrastructure;

use Clube\Kernel\Module\DadosDeDemonstracao;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Clube\Shared\Cpf;
use Psr\Clock\ClockInterface;

/**
 * O associado fictício usado nas telas e nos testes.
 */
final class AssociadoDeDemonstracao implements DadosDeDemonstracao
{
    public const string CPF = '52998224725';

    public function __construct(
        private readonly AssociadoRepository $associados,
        private readonly CategoriaRepository $categorias,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function ordem(): int
    {
        return 10;
    }

    public function criar(): string
    {
        if (!$this->associados->existeCpf(self::CPF)) {
            $titular = null;
            foreach ($this->categorias->ativas() as $categoria) {
                $titular = $categoria->nome === 'Titular' ? $categoria->id : $titular;
            }
            $this->associados->salvar(new Associado(
                id: null,
                nome: 'Carlos Andrade',
                cpf: new Cpf(self::CPF),
                email: 'carlos@exemplo.com',
                categoriaId: $titular,
                consentimentoEm: $this->relogio->now(),
            ));
        }

        return 'Associado de demonstração garantido (Carlos Andrade).';
    }
}
