<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Connection;
use Psr\Clock\ClockInterface;

/**
 * A sessão de quem já provou quem é (web). Não sabe COMO a pessoa provou: isso é dos
 * meios de autenticação (ADR 0008). Guarda só o id e recarrega os dados do banco a
 * cada requisição, que é a fonte da verdade.
 *
 * Termina por falta de uso (autenticacao.sessao_minutos). A tela avisa antes e deixa continuar.
 */
final class SessionAuth
{
    private const string USUARIO = 'user_id';
    private const string VERSAO = 'versao';
    private const string PENDENTE = 'acesso_pendente';
    private const string RECADO = 'recados';
    private const string EM_USO = 'em_uso';
    private const int MAXIMO_DE_RECADOS = 10;

    public function __construct(
        private readonly Connection $connection,
        private readonly Config $config,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function minutos(): int
    {
        return max(10, (int) $this->config->get('autenticacao.sessao_minutos', 120));
    }

    /**
     * @return array{id:int, nome:string, email:string, is_admin:bool, operacional:bool, associado_id:?int}|null
     */
    public function usuarioAtual(): ?array
    {
        $this->retomarSessao();
        $id = $_SESSION[self::USUARIO] ?? null;
        if (!is_int($id)) {
            return null;
        }
        $agora = $this->relogio->now()->getTimestamp();
        if ($agora - (int) ($_SESSION[self::EM_USO] ?? 0) > $this->minutos() * 60) {
            $_SESSION = [];

            return null;
        }
        $_SESSION[self::EM_USO] = $agora;

        $row = $this->connection->db()->fetchAssociative(
            'SELECT id, nome, email, is_admin, operacional, associado_id, versao_sessao
               FROM usuarios WHERE id = ? AND ativo = TRUE',
            [$id],
        );
        // Versão diferente: todas as sessões da pessoa foram encerradas (ex.: trocou a senha).
        if ($row === false || (int) $row['versao_sessao'] !== ($_SESSION[self::VERSAO] ?? null)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'nome' => (string) $row['nome'],
            'email' => (string) $row['email'],
            'is_admin' => (bool) $row['is_admin'],
            'operacional' => (bool) $row['operacional'],
            'associado_id' => $row['associado_id'] !== null ? (int) $row['associado_id'] : null,
        ];
    }

    /**
     * Abre a sessão da pessoa já autenticada, com um identificador novo.
     */
    public function abrir(int $usuarioId): void
    {
        $this->iniciarSessao();
        $_SESSION = [
            self::USUARIO => $usuarioId,
            self::EM_USO => $this->relogio->now()->getTimestamp(),
            self::VERSAO => (int) $this->connection->db()
                ->fetchOne('SELECT versao_sessao FROM usuarios WHERE id = ?', [$usuarioId]),
        ];
        $this->trocarIdentificador();
    }

    /**
     * Encerra as sessões da pessoa em todos os aparelhos.
     */
    public function encerrarTodas(int $usuarioId): void
    {
        $this->connection->db()
            ->executeStatement('UPDATE usuarios SET versao_sessao = versao_sessao + 1 WHERE id = ?', [$usuarioId]);
    }

    public function sair(): void
    {
        $this->retomarSessao();
        $_SESSION = [];
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Guarda o meio do caminho de uma entrada em etapas. Não dá acesso a nada.
     *
     * @param array<string,mixed> $pendente
     */
    public function guardarPendente(array $pendente): void
    {
        $this->iniciarSessao();
        $_SESSION = [self::PENDENTE => $pendente];
        $this->trocarIdentificador();
    }

    /**
     * @return array<string,mixed>|null
     */
    public function pendente(): ?array
    {
        $this->retomarSessao();
        $pendente = $_SESSION[self::PENDENTE] ?? null;

        return is_array($pendente) ? $pendente : null;
    }

    public function esquecerPendente(): void
    {
        $this->retomarSessao();
        unset($_SESSION[self::PENDENTE]);
    }

    /**
     * Para {@see Recados}: um texto que só a tela deste endereço mostra. Sem sessão, não guarda.
     *
     * @param array{tipo:string, texto:string} $recado
     */
    public function guardarRecado(string $endereco, array $recado): void
    {
        $this->retomarSessao();
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[self::RECADO] = [$endereco => $recado] + $this->recados();
            // O de uma tela que nunca chegou a abrir não se acumula.
            $_SESSION[self::RECADO] = array_slice($_SESSION[self::RECADO], 0, self::MAXIMO_DE_RECADOS, true);
        }
    }

    /**
     * @return array{tipo:string, texto:string}|null
     */
    public function tirarRecado(string $endereco): ?array
    {
        $this->retomarSessao();
        $recado = $this->recados()[$endereco] ?? null;
        if ($recado !== null) {
            unset($_SESSION[self::RECADO][$endereco]);
        }

        return $recado;
    }

    /**
     * @return array<string,array{tipo:string, texto:string}> por endereço
     */
    private function recados(): array
    {
        $recados = $_SESSION[self::RECADO] ?? [];

        return is_array($recados) ? $recados : [];
    }

    /**
     * Retoma a sessão de quem já tem uma; nunca cria. Assim, visitar o site não
     * gera cookie, e um envio vindo de outro site (que chega sem o cookie) não
     * recebe uma sessão nova que derrubaria o login da pessoa.
     */
    private function retomarSessao(): void
    {
        if (isset($_COOKIE[(string) session_name()])) {
            $this->iniciarSessao();
        }
    }

    private function iniciarSessao(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
            // Pasta própria: na do sistema operacional, uma faxina apagaria as sessões em 24 minutos.
            $pasta = $this->config->basePath . '/storage/sessoes';
            if (!is_dir($pasta)) {
                @mkdir($pasta, 0700, true);
            }
            session_start([
                'save_path' => $pasta,
                'gc_maxlifetime' => $this->minutos() * 60,
                'gc_probability' => 1,
                'gc_divisor' => 100,
                'use_strict_mode' => true,
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => $this->conexaoSegura(),
            ]);
        }
    }

    /**
     * Identificador novo a cada mudança de nível: quem conhecia o anterior fica de fora.
     */
    private function trocarIdentificador(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * HTTPS direto ou terminado num proxy. Confiar no cabeçalho aqui é inofensivo:
     * ele só pode tornar o cookie MAIS restrito.
     */
    private function conexaoSegura(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';

        return ($https !== '' && $https !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
}
