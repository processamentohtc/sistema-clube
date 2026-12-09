<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

/**
 * Grava linhas em um arquivo comprimido e cifrado (XChaCha20-Poly1305, da libsodium). Sem a chave
 * não se lê nada; qualquer mudança, corte ou troca de ordem é percebida ao abrir.
 */
final class EscritorDeBackup
{
    public const string MARCA = "CLUBE-BACKUP-1\n";

    private const int PEDACO = 65536;

    /** @var resource */
    private $arquivo;

    private string $estado;
    private \DeflateContext $compressor;
    private string $espera = '';

    public function __construct(string $caminho, ChaveDeBackup $chave)
    {
        $arquivo = @fopen($caminho, 'xb');
        $compressor = deflate_init(ZLIB_ENCODING_DEFLATE);
        if ($arquivo === false || $compressor === false) {
            throw new \RuntimeException('Não foi possível criar o arquivo de backup. Confira a pasta e a permissão de escrita.');
        }
        @chmod($caminho, 0600);
        [$this->estado, $inicio] = sodium_crypto_secretstream_xchacha20poly1305_init_push($chave->binaria);
        $this->arquivo = $arquivo;
        $this->compressor = $compressor;
        $this->gravar(self::MARCA . $inicio);
    }

    /**
     * @param array<array-key,mixed> $dados
     */
    public function linha(array $dados): void
    {
        $this->espera .= $this->comprimir(json_encode($dados, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", ZLIB_NO_FLUSH);
        while (strlen($this->espera) >= self::PEDACO) {
            $this->cifrar(substr($this->espera, 0, self::PEDACO), SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
            $this->espera = substr($this->espera, self::PEDACO);
        }
    }

    public function fechar(): void
    {
        $this->espera .= $this->comprimir('', ZLIB_FINISH);
        $this->cifrar($this->espera, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
        if (!fflush($this->arquivo) || !fclose($this->arquivo)) {
            throw new \RuntimeException('O backup não pôde ser concluído. Há espaço em disco?');
        }
    }

    private function comprimir(string $texto, int $modo): string
    {
        $pedaco = deflate_add($this->compressor, $texto, $modo);

        return $pedaco === false ? throw new \RuntimeException('Falha ao comprimir o backup.') : $pedaco;
    }

    private function cifrar(string $pedaco, int $marca): void
    {
        $cifrado = sodium_crypto_secretstream_xchacha20poly1305_push($this->estado, $pedaco, self::MARCA, $marca);
        $this->gravar(pack('N', strlen($cifrado)) . $cifrado);
    }

    private function gravar(string $bytes): void
    {
        if (fwrite($this->arquivo, $bytes) !== strlen($bytes)) {
            throw new \RuntimeException('O backup não pôde ser gravado inteiro. Há espaço em disco?');
        }
    }
}
