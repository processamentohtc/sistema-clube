<?php

declare(strict_types=1);

/**
 * Backup dos dois bancos em um arquivo cifrado (ADR 0022).
 *
 * chave: crie com `php bin/console backup:chave` e guarde também FORA do servidor. Sem ela, nenhum
 * backup pode ser aberto, nem por nós.
 * pasta: onde o backup diário é gravado. Vazia, não há backup automático. O ideal é uma pasta que
 * outro equipamento copie: um backup no mesmo disco não salva de um disco queimado.
 */
return [
    'chave' => env('BACKUP_CHAVE', ''),
    'pasta' => env('BACKUP_PASTA', ''),
    'manter' => (int) env('BACKUP_MANTER', 30),
];
