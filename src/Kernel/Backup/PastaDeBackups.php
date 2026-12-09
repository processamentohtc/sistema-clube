<?php

declare(strict_types=1);

namespace Clube\Kernel\Backup;

use Clube\Kernel\Config\Config;

/**
 * Onde ficam os backups automáticos (BACKUP_PASTA), e por quanto tempo.
 */
final class PastaDeBackups
{
    private const string NOME = '/^clube-(\d{8}-\d{6})\.backup$/D';

    public function __construct(private readonly Config $config)
    {
    }

    public static function nome(\DateTimeImmutable $quando): string
    {
        return 'clube-' . $quando->format('Ymd-His') . '.backup';
    }

    /**
     * Pasta e chave preenchidas?
     */
    public function configurada(): bool
    {
        return $this->caminho() !== '' && (string) $this->config->get('backup.chave', '') !== '';
    }

    public function caminho(): string
    {
        $pasta = rtrim((string) $this->config->get('backup.pasta', ''), '/\\');
        $absoluta = preg_match('#^([A-Za-z]:|/|\\\\)#', $pasta) === 1;

        return $pasta === '' || $absoluta ? $pasta : $this->config->basePath . '/' . $pasta;
    }

    public function maisRecente(): ?\DateTimeImmutable
    {
        $arquivos = $this->arquivos();
        $ultimo = end($arquivos);
        if ($ultimo === false || preg_match(self::NOME, $ultimo, $m) !== 1) {
            return null;
        }
        $quando = \DateTimeImmutable::createFromFormat('Ymd-His', $m[1]);

        return $quando === false ? null : $quando;
    }

    /**
     * Apaga os mais antigos que passam do limite. Só toca em arquivos com o nome dos nossos.
     */
    public function limpar(): void
    {
        $manter = max(1, (int) $this->config->get('backup.manter', 30));
        foreach (array_slice($this->arquivos(), 0, -$manter) as $antigo) {
            @unlink($this->caminho() . '/' . $antigo);
        }
    }

    /**
     * @return list<string> do mais antigo ao mais recente
     */
    private function arquivos(): array
    {
        $pasta = $this->caminho();
        $nomes = $pasta !== '' && is_dir($pasta) ? scandir($pasta) : [];

        return array_values(array_filter($nomes ?: [], static fn (string $nome): bool => preg_match(self::NOME, $nome) === 1));
    }
}
