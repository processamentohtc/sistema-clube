<?php

declare(strict_types=1);

use Clube\Modules\Identidade\Domain\LinksDeSenha;
use Clube\Modules\Identidade\Domain\PapelDeAcesso;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Psr\Container\ContainerInterface;

/**
 * Um papel criado pelo clube e um link de senha em aberto, para a conta do associado.
 */
return static function (ContainerInterface $c): array {
    $c->get(PapelRepository::class)->salvar(new PapelDeAcesso(null, 'Portaria', 'Recebe os visitantes', ['eventos.ver']));

    return ['chave' => $c->get(LinksDeSenha::class)->criar(2, new \DateTimeImmutable('+1 day'))];
};
