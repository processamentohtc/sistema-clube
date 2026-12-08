<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Database\Migrator;
use Clube\Kernel\Events\DomainEvent;
use Clube\Shared\TextoDeBusca;
use Doctrine\DBAL\ParameterType;
use Psr\Clock\ClockInterface;
use Throwable;

/**
 * Trilha de auditoria em BANCO SEPARADO (doc 15, ADR 0015).
 *
 * - Separada: grava via {@see AuditConnection} (banco próprio, isolado).
 * - Só acrescenta: esta classe nunca altera nem apaga um registro.
 * - Encadeada: cada registro leva o resumo do anterior ({@see Corrente}).
 * - Legível: guarda uma frase pronta para humanos, o registro afetado e o que mudou.
 * - Garantida: se o banco falhar, o registro inteiro vai para o arquivo de auditoria.
 *
 * As tabelas são criadas na primeira gravação: a auditoria é obrigatória e não pode
 * depender de alguém ter rodado `db:migrate`.
 */
final class AuditStore
{
    private bool $esquemaGarantido = false;

    public function __construct(
        private readonly AuditConnection $connection,
        private readonly AuditContext $contexto,
        private readonly UserAgentParser $agentes,
        private readonly AuditLogger $reserva,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * Guarda o que interessa a quem confere: recusas, saída, acesso a dado pessoal e envios que
     * não viraram um fato. Abrir uma tela comum não entra: seria quase toda a trilha.
     */
    public function registrarAcesso(AccessOccurred $evento): void
    {
        $leitura = in_array($evento->metodo, ['GET', 'HEAD'], true);
        if ($evento->status < 400 && ($leitura ? !self::leituraQueImporta($evento->operacao) : $this->contexto->teveFato())) {
            return;
        }

        $registro = $evento->registroTipo !== null && $evento->registroId !== null
            ? $this->registroConhecido($evento->registroTipo, mb_substr($evento->registroId, 0, 60))
            : null;
        $frase = $evento->frase ?? sprintf('Acessou %s %s.', $evento->metodo, $evento->caminho);
        if ($registro !== null) {
            $frase = sprintf('%s (%s).', rtrim($frase, '.'), $registro['registro_nome']);
        }

        $this->inserir([
            'tipo' => 'acesso',
            'origem' => $evento->origem,
            'usuario' => $evento->usuario,
            'usuario_id' => $evento->usuarioId,
            'ip' => $evento->ip,
            'user_agent' => $evento->navegador,
            'modulo' => $evento->modulo,
            'operacao' => $evento->operacao,
            'sensivel' => in_array($evento->status, [403, 429], true) || str_starts_with($evento->operacao, 'Exportação'),
            'descricao' => $this->comResultado($frase, $evento->status),
            'detalhes' => ['metodo' => $evento->metodo, 'caminho' => $evento->caminho, 'status' => $evento->status],
        ] + ($registro ?? []));
    }

    /**
     * De quem era a ficha aberta. A rota só sabe o número; o nome é o último que a trilha viu.
     *
     * @return array{registro_tipo:string, registro_id:string, registro_nome:string, registro_endereco:?string}
     */
    private function registroConhecido(string $tipo, string $id): array
    {
        try {
            $ultimo = $this->connection->db()->fetchAssociative(
                "SELECT registro_nome, registro_endereco FROM registros_auditoria WHERE registro_tipo = ? AND registro_id = ? AND tipo = 'dominio' ORDER BY numero DESC LIMIT 1",
                [$tipo, $id],
            );
        } catch (Throwable) {
            $ultimo = false; // sem o nome, o acesso ainda é registrado
        }

        return [
            'registro_tipo' => $tipo,
            'registro_id' => $id,
            'registro_nome' => $ultimo !== false && $ultimo['registro_nome'] !== null ? (string) $ultimo['registro_nome'] : 'nº ' . $id,
            'registro_endereco' => $ultimo !== false && $ultimo['registro_endereco'] !== null ? (string) $ultimo['registro_endereco'] : null,
        ];
    }

    public function registrarEventoDeDominio(DomainEvent $evento): void
    {
        $this->contexto->contarFato();
        $fato = $evento->fato();

        $this->inserir([
            'tipo' => 'dominio',
            'origem' => $this->contexto->origem(),
            'usuario' => $this->contexto->usuario(),
            'usuario_id' => $this->contexto->usuarioId(),
            'ip' => $this->contexto->ip(),
            'user_agent' => $this->contexto->userAgent(),
            'modulo' => $this->moduloDoNamespace($evento::class),
            'operacao' => $fato->acao,
            'sensivel' => $fato->sensivel,
            'registro_tipo' => $fato->tipo,
            'registro_id' => $fato->id,
            'registro_nome' => $fato->nome,
            'registro_endereco' => $fato->endereco,
            'descricao' => $evento->descricaoAuditoria(),
            'mudancas' => $fato->mudancas,
            'justificativa' => $fato->justificativa,
            'detalhes' => ['evento' => $evento::class],
        ]);
    }

    public function garantirEsquema(): void
    {
        if (!$this->esquemaGarantido) {
            (new Migrator($this->connection, [__DIR__ . '/migrations'], $this->relogio))->run();
            $this->esquemaGarantido = true;
        }
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function inserir(array $dados): void
    {
        $linha = $this->montar($dados);

        try {
            try {
                $this->encadear($linha);
            } catch (Throwable $e) {
                if ($this->esquemaGarantido) {
                    throw $e;
                }
                $this->garantirEsquema(); // banco novo, ou de uma versão anterior
                $this->encadear($linha);
            }
        } catch (Throwable $e) {
            // Nunca quebrar a resposta à pessoa por causa da auditoria, nem perder o fato.
            $this->reserva->registrar(
                '[FALHA AO GRAVAR NO BANCO DE AUDITORIA] ' . $linha['descricao'],
                ['erro' => $e->getMessage(), 'registro' => $linha],
            );
        }
    }

    /**
     * Um registro por vez: a primeira instrução já reserva a linha do estado, e quem chegar
     * junto espera. Assim dois registros nunca apontam para o mesmo anterior, em nenhum banco.
     *
     * @param array<string,mixed> $linha
     */
    private function encadear(array $linha): void
    {
        $db = $this->connection->db();
        $db->transactional(static function () use ($db, $linha): void {
            $db->executeStatement('UPDATE trilha_estado SET numero = numero + 1 WHERE id = 1');
            $estado = $db->fetchAssociative('SELECT numero, resumo FROM trilha_estado WHERE id = 1');
            if ($estado === false) {
                throw new \RuntimeException('O estado da trilha sumiu.');
            }

            $linha['numero'] = (int) $estado['numero'];
            $linha['resumo'] = Corrente::resumo((string) $estado['resumo'], $linha);
            $db->insert('registros_auditoria', $linha, ['sensivel' => ParameterType::BOOLEAN]);
            $db->update('trilha_estado', ['resumo' => $linha['resumo']], ['id' => 1]);
        });
    }

    /**
     * O registro como vai para o banco. Cortado aqui, e não por ele, para o resumo conferir.
     *
     * @param array<string,mixed> $dados
     * @return array<string,mixed>
     */
    private function montar(array $dados): array
    {
        $agente = $this->agentes->interpretar((string) $dados['user_agent']);
        $curto = static fn (string $campo, int $tamanho): ?string => isset($dados[$campo])
            ? mb_substr((string) $dados[$campo], 0, $tamanho)
            : null;

        return [
            // Sempre em UTC, para a trilha ter uma só ordem no tempo; a tela converte.
            'ocorrido_em' => $this->relogio->now()->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM),
            'tipo' => $dados['tipo'],
            'origem' => $dados['origem'],
            'usuario' => $curto('usuario', 190) ?? '',
            'usuario_id' => $dados['usuario_id'],
            'ip' => $curto('ip', 64),
            'sistema_operacional' => mb_substr($agente['so'], 0, 100),
            'navegador' => mb_substr($agente['navegador'], 0, 100),
            'dispositivo' => mb_substr($agente['dispositivo'], 0, 100),
            'modulo' => $curto('modulo', 190),
            'operacao' => $curto('operacao', 190),
            'sensivel' => (bool) $dados['sensivel'],
            'registro_tipo' => $curto('registro_tipo', 60),
            'registro_id' => $curto('registro_id', 60),
            'registro_nome' => $curto('registro_nome', 190),
            'registro_endereco' => $curto('registro_endereco', 190),
            'descricao' => (string) $dados['descricao'],
            'mudancas' => ($dados['mudancas'] ?? []) === [] ? null : self::json($dados['mudancas']),
            'justificativa' => $dados['justificativa'] ?? null,
            'user_agent' => (string) $dados['user_agent'],
            'detalhes' => self::json($dados['detalhes']),
            'busca' => TextoDeBusca::de((string) $dados['usuario'], (string) $dados['descricao'], (string) ($dados['registro_nome'] ?? '')),
        ];
    }

    private static function leituraQueImporta(string $operacao): bool
    {
        return str_ends_with($operacao, 'dados pessoais') || $operacao === 'Logout';
    }

    private static function json(mixed $valor): string
    {
        return json_encode($valor, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function comResultado(string $descricao, int $status): string
    {
        if ($status < 400) {
            return $descricao;
        }

        $motivo = match (true) {
            $status === 401, $status === 403 => 'acesso negado',
            $status === 429 => 'bloqueado por excesso de tentativas',
            $status >= 500 => 'falha no sistema',
            default => 'não concluído',
        };

        return sprintf('Tentou: %s (%s, status %d)', lcfirst($descricao), $motivo, $status);
    }

    private function moduloDoNamespace(string $classe): string
    {
        return preg_match('#^Clube\\\\Modules\\\\([^\\\\]+)\\\\#', $classe, $m) === 1 ? $m[1] : 'Núcleo';
    }
}
