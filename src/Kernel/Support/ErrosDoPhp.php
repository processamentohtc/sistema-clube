<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

use Psr\Log\LoggerInterface;

/**
 * Avisos do PHP vão para o log, nunca para a tela: eles revelam caminhos e nomes
 * internos. Exceções seguem com o middleware ErrorHandler. Usado só na web; nos
 * testes, um aviso continua derrubando o teste.
 */
final class ErrosDoPhp
{
    public static function registrarEm(LoggerInterface $logger): void
    {
        ini_set('display_errors', '0');

        set_error_handler(
            static function (int $nivel, string $mensagem, string $arquivo, int $linha) use ($logger): bool {
                // Respeita o operador @ e o nível configurado.
                if ((error_reporting() & $nivel) !== 0) {
                    $logger->warning('Aviso do PHP: ' . $mensagem, ['arquivo' => $arquivo, 'linha' => $linha]);
                }

                return true;
            }
        );
    }
}
