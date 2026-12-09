<?php

declare(strict_types=1);

/**
 * Servidor de e-mail de mentira para o ensaio de instalação: aceita tudo e guarda em uma pasta.
 * Uso: php smtp.php <porta> <pasta>
 */
[, $porta, $pasta] = $_SERVER['argv'];
$servidor = stream_socket_server("tcp://127.0.0.1:{$porta}", $codigo, $erro) ?: exit("Não abriu: {$erro}\n");

for (;;) {
    $conexao = @stream_socket_accept($servidor, 3600);
    if ($conexao === false) {
        continue;
    }
    $dizer = static fn (string $linha) => fwrite($conexao, $linha . "\r\n");
    $dizer('220 ensaio');
    while (($linha = fgets($conexao)) !== false) {
        $comando = strtoupper(substr($linha, 0, 4));
        if ($comando === 'DATA') {
            $dizer('354 pode mandar');
            $carta = '';
            while (($parte = fgets($conexao)) !== false && rtrim($parte, "\r\n") !== '.') {
                $carta .= $parte;
            }
            file_put_contents($pasta . '/' . microtime(true) . '.eml', $carta);
            $dizer('250 guardada');
        } elseif ($comando === 'QUIT') {
            $dizer('221 tchau');
            break;
        } else {
            $dizer('250 certo');
        }
    }
    fclose($conexao);
}
