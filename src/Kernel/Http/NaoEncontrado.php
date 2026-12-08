<?php

declare(strict_types=1);

namespace Clube\Kernel\Http;

/**
 * O registro pedido não existe, ou a pessoa não pode saber que existe. Lance de um
 * controller: a resposta 404, com a tela padrão, sai sozinha.
 */
final class NaoEncontrado extends \RuntimeException
{
}
