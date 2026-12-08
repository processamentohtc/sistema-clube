<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos]. Cada campo é
 * atacado sozinho por EntradasHostisTest (ADR 0006).
 */
return [
    'POST /portal/inscricoes/{id:\d+}/pagar' => ['carlos@clube.test', []],
    'POST /inscricao/{codigo:ins_[a-f0-9]+}/pagar' => [null, []],
    'POST /pagamentos/aviso' => [null, []],
    'POST /pagamento-simulado/{referencia:pag_[a-f0-9]+}' => [null, ['resultado' => 'aprovado']],
];
