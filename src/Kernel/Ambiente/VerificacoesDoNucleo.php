<?php

declare(strict_types=1);

namespace Clube\Kernel\Ambiente;

use Clube\Kernel\Backup\PastaDeBackups;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Correio\Correio;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Http\Rede;
use Clube\Kernel\Module\Catalogo;
use Clube\Kernel\Support\EnderecoOficial;
use Clube\Kernel\Tarefas\Rotinas;
use Psr\Clock\ClockInterface;

final class VerificacoesDoNucleo
{
    private const array EXTENSOES = ['mbstring', 'openssl', 'sodium', 'zlib'];
    private const int MINUTOS_SEM_TAREFAS = 10;
    private const int HORAS_SEM_BACKUP = 48;

    public function __construct(
        private readonly Config $config,
        private readonly EnderecoOficial $endereco,
        private readonly Correio $correio,
        private readonly Connection $conexao,
        private readonly Catalogo $catalogo,
        private readonly Rotinas $rotinas,
        private readonly PastaDeBackups $backups,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * Cada uma por si: sem o banco, as que não dependem dele ainda dizem o que falta.
     *
     * @return list<\Closure(): list<Verificacao>>
     */
    public function todas(): array
    {
        return [
            fn (): array => [$this->config->get('app.env') === 'production'
                ? Verificacao::certo('O ambiente é de produção.')
                : Verificacao::erro('APP_ENV não é "production": contas de demonstração e simuladores são aceitos.')],
            fn (): array => [$this->endereco()],
            fn (): array => [$this->extensoes()],
            fn (): array => [$this->redeInterna()],
            fn (): array => [$this->pastas()],
            fn (): array => [$this->separacaoDosBancos()],
            $this->banco(...),
            fn (): array => [$this->tarefas()],
            fn (): array => [$this->backup()],
            fn (): array => [$this->correio->ligado()
                ? Verificacao::certo('O envio de e-mail está configurado. Teste com: php bin/console correio:testar voce@exemplo.com')
                : Verificacao::atencao('Sem e-mail: quem esquece a senha depende da secretaria, e ninguém é avisado de mudanças na própria conta.')],
        ];
    }

    private function endereco(): Verificacao
    {
        return match (true) {
            !$this->endereco->definido() => Verificacao::erro('APP_URL está vazio ou errado. Use só o endereço, como https://sistema.clube.com.br.'),
            !$this->endereco->comHttps() => Verificacao::erro('APP_URL precisa começar com https: sem isso, senhas viajam abertas.'),
            default => Verificacao::certo('O endereço é ' . $this->endereco->completo('') . ', com HTTPS obrigatório.'),
        };
    }

    private function extensoes(): Verificacao
    {
        $faltam = array_filter(self::EXTENSOES, static fn (string $extensao): bool => !extension_loaded($extensao));

        return $faltam === []
            ? Verificacao::certo('PHP ' . PHP_VERSION . ', com as extensões necessárias.')
            : Verificacao::erro('Faltam extensões do PHP: ' . implode(', ', $faltam) . '.');
    }

    private function redeInterna(): Verificacao
    {
        try {
            return (new Rede((string) $this->config->get('app.rede_interna', '')))->vazia()
                ? Verificacao::certo('A área da equipe abre de qualquer lugar, com senha. Para limitar à rede do clube, use APP_REDE_INTERNA.')
                : Verificacao::certo('A área da equipe só abre nas redes de APP_REDE_INTERNA.');
        } catch (\InvalidArgumentException $e) {
            return Verificacao::erro('APP_REDE_INTERNA: ' . $e->getMessage());
        }
    }

    private function pastas(): Verificacao
    {
        $sem = array_filter(['storage', 'storage/logs'], fn (string $pasta): bool => !is_writable($this->config->basePath . '/' . $pasta));

        return $sem === []
            ? Verificacao::certo('As pastas de trabalho aceitam escrita.')
            : Verificacao::erro('Sem permissão de escrita em: ' . implode(', ', $sem) . '.');
    }

    private function separacaoDosBancos(): Verificacao
    {
        return (string) $this->config->get('database.dsn', '') === (string) $this->config->get('auditoria.dsn', '')
            ? Verificacao::erro('A auditoria está no mesmo banco do sistema. Preencha AUDIT_DB_DSN com outro.')
            : Verificacao::certo('A auditoria tem o próprio banco.');
    }

    /**
     * @return list<Verificacao>
     */
    private function banco(): array
    {
        $pendentes = (new Migrator($this->conexao, $this->catalogo->migrations(), $this->relogio))->pendentes();

        return [
            $pendentes === []
                ? Verificacao::certo('O banco está na versão do sistema.')
                : Verificacao::erro('O banco está desatualizado. Rode: php bin/console db:migrate'),
            ...(str_starts_with((string) $this->config->get('database.dsn', ''), 'sqlite:')
                ? [Verificacao::atencao('O banco é SQLite. Serve para ensaio; para o uso diário, prefira PostgreSQL ou MariaDB.')]
                : []),
        ];
    }

    private function tarefas(): Verificacao
    {
        $ultima = $this->rotinas->ultimaRodada();

        return $ultima !== null && $ultima > $this->relogio->now()->modify('-' . self::MINUTOS_SEM_TAREFAS . ' minutes')
            ? Verificacao::certo('As tarefas automáticas estão rodando.')
            : Verificacao::erro('As tarefas automáticas não estão rodando. Agende, a cada minuto: php bin/console tarefas:rodar');
    }

    private function backup(): Verificacao
    {
        if (!$this->backups->configurada()) {
            return Verificacao::erro('Não há backup automático. Preencha BACKUP_CHAVE (php bin/console backup:chave) e BACKUP_PASTA.');
        }
        $ultimo = $this->backups->maisRecente();

        return $ultimo !== null && $ultimo > $this->relogio->now()->modify('-' . self::HORAS_SEM_BACKUP . ' hours')
            ? Verificacao::certo('Há um backup de ' . $ultimo->format('d/m/Y H:i') . '. Confira se ele é copiado para fora deste servidor.')
            : Verificacao::erro('O backup está configurado, mas não há nenhum recente. Rode: php bin/console backup:fazer');
    }
}
