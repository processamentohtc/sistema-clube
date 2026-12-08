<?php

declare(strict_types=1);

namespace Clube\Modules\Pagamentos\Domain;

/**
 * O provedor não conseguiu abrir a cobrança (fora do ar, recusou etc.).
 */
final class FalhaNoGateway extends \RuntimeException
{
}
