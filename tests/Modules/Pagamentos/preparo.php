<?php

declare(strict_types=1);

use Clube\Modules\Pagamentos\Domain\Pagamento;
use Clube\Modules\Pagamentos\Domain\PagamentoRepository;
use Clube\Shared\Dinheiro;
use Psr\Container\ContainerInterface;

/**
 * Uma cobrança em aberto para a inscrição criada pelo preparo de Inscricoes.
 */
return static fn (ContainerInterface $c): array => [
    'referencia' => $c->get(PagamentoRepository::class)->abrir(Pagamento::novo(1, new Dinheiro(8000), 'simulado'))->referencia,
];
