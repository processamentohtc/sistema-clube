<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

/**
 * Lê o que o {@see EscritorDeBackup} gravou. Só devolve o que confere com a chave.
 */
final class LeitorDeBackup
{
    private const int MAIOR_PEDACO = 1_048_576;

    public function __construct(
        private readonly string $caminho,
        private readonly ChaveDeBackup $chave,
    ) {
    }

    /**
     * @return \Generator<int, array<array-key,mixed>>
     * @throws BackupIlegivel
     */
    public function linhas(): \Generator
    {
        $arquivo = @fopen($this->caminho, 'rb');
        if ($arquivo === false) {
            throw new BackupIlegivel('Não foi possível abrir o arquivo.');
        }
        try {
            $resto = '';
            foreach ($this->pedacos($arquivo) as $texto) {
                $resto .= $texto;
                while (($fim = strpos($resto, "\n")) !== false) {
                    /** @var array<array-key,mixed> $linha */
                    $linha = json_decode(substr($resto, 0, $fim), true, 64, JSON_THROW_ON_ERROR);
                    yield $linha;
                    $resto = substr($resto, $fim + 1);
                }
            }
        } finally {
            fclose($arquivo);
        }
    }

    /**
     * @param resource $arquivo
     * @return \Generator<int, string>
     */
    private function pedacos($arquivo): \Generator
    {
        $tamanhoDoInicio = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES;
        if (fread($arquivo, strlen(EscritorDeBackup::MARCA)) !== EscritorDeBackup::MARCA) {
            throw new BackupIlegivel('Este arquivo não é um backup do sistema.');
        }
        $estado = sodium_crypto_secretstream_xchacha20poly1305_init_pull($this->ler($arquivo, $tamanhoDoInicio), $this->chave->binaria);
        $descompressor = inflate_init(ZLIB_ENCODING_DEFLATE);
        if ($descompressor === false) {
            throw new \RuntimeException('Falha ao preparar a leitura.');
        }

        do {
            /** @var array{1:int} $tamanho */
            $tamanho = unpack('N', $this->ler($arquivo, 4));
            if ($tamanho[1] > self::MAIOR_PEDACO) {
                throw $this->alterado();
            }
            $aberto = sodium_crypto_secretstream_xchacha20poly1305_pull($estado, $this->ler($arquivo, $tamanho[1]), EscritorDeBackup::MARCA);
            if ($aberto === false) {
                throw $this->alterado();
            }
            [$comprimido, $marca] = $aberto;
            $texto = inflate_add($descompressor, $comprimido);
            if ($texto === false) {
                throw $this->alterado();
            }
            yield $texto;
        } while ($marca !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
    }

    /**
     * @param resource $arquivo
     */
    private function ler($arquivo, int $quantos): string
    {
        $bytes = '';
        while (strlen($bytes) < $quantos) {
            $mais = fread($arquivo, $quantos - strlen($bytes));
            if ($mais === false || $mais === '') {
                throw new BackupIlegivel('O arquivo está incompleto: a cópia foi interrompida.');
            }
            $bytes .= $mais;
        }

        return $bytes;
    }

    private function alterado(): BackupIlegivel
    {
        return new BackupIlegivel('O arquivo foi alterado, ou a BACKUP_CHAVE não é a dele.');
    }
}
