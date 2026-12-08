<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

use Clube\Kernel\Events\DomainEvent;
use PDO;
use Throwable;

/**
 * Trilha de auditoria em BANCO SEPARADO (doc 15).
 *
 * - Separada: grava via {@see AuditConnection} (banco próprio, isolado).
 * - Append-only: esta classe só INSERE e nunca atualiza/apaga (imutável).
 * - Legível: cada registro guarda uma frase pronta para humanos + os dados
 *   técnicos (usuário, hora, IP, S.O., navegador, dispositivo, módulo, operação).
 * - Garantida: se a escrita no banco falhar, o evento ainda é espelhado no
 *   arquivo de auditoria, para não se perder e poder ser reprocessado.
 *
 * O esquema é criado sob demanda (idempotente), então a trilha funciona mesmo
 * antes do `db:migrate` — auditoria é obrigatória e não pode depender de setup.
 */
final class AuditStore
{
    private bool $esquemaGarantido = false;

    public function __construct(
        private readonly AuditConnection $connection,
        private readonly AuditContext $contexto,
        private readonly UserAgentParser $agentes,
        private readonly AuditLogger $espelhoArquivo,
    ) {
    }

    public function registrarAcesso(AccessOccurred $evento): void
    {
        [$modulo, $operacao, $descricao] = $this->descreverAcesso(
            $evento->metodo,
            $evento->caminho,
            $evento->status,
        );

        $this->inserir([
            'tipo' => 'acesso',
            'usuario' => $evento->usuario,
            'usuario_id' => $evento->usuarioId,
            'ip' => $evento->ip,
            'user_agent' => $evento->navegador,
            'modulo' => $modulo,
            'operacao' => $operacao,
            'alvo' => null,
            'descricao' => $descricao,
            'detalhes' => ['metodo' => $evento->metodo, 'caminho' => $evento->caminho, 'status' => $evento->status],
        ]);
    }

    public function registrarEventoDeDominio(DomainEvent $evento): void
    {
        $this->inserir([
            'tipo' => 'dominio',
            'usuario' => $this->contexto->usuario(),
            'usuario_id' => $this->contexto->usuarioId(),
            'ip' => $this->contexto->ip(),
            'user_agent' => $this->contexto->userAgent(),
            'modulo' => $this->moduloDoNamespace($evento::class),
            'operacao' => $this->operacaoDoEvento($evento::class),
            'alvo' => null,
            'descricao' => $evento->descricaoAuditoria(),
            'detalhes' => ['evento' => $evento::class],
        ]);
    }

    public function garantirEsquema(): void
    {
        if ($this->esquemaGarantido) {
            return;
        }

        $this->connection->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS registros_auditoria (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ocorrido_em TEXT NOT NULL,
                tipo TEXT NOT NULL,
                usuario TEXT NOT NULL,
                usuario_id INTEGER NULL,
                ip TEXT NULL,
                sistema_operacional TEXT NULL,
                navegador TEXT NULL,
                dispositivo TEXT NULL,
                modulo TEXT NULL,
                operacao TEXT NULL,
                alvo TEXT NULL,
                descricao TEXT NOT NULL,
                user_agent TEXT NULL,
                detalhes TEXT NULL
            )'
        );
        $pdo = $this->connection->pdo();
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_aud_ocorrido ON registros_auditoria(ocorrido_em)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_aud_usuario ON registros_auditoria(usuario)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_aud_modulo ON registros_auditoria(modulo)');

        $this->esquemaGarantido = true;
    }

    /**
     * @param array{
     *   tipo:string, usuario:string, usuario_id:?int, ip:string, user_agent:string,
     *   modulo:?string, operacao:?string, alvo:?string, descricao:string,
     *   detalhes:array<string,mixed>
     * } $dados
     */
    private function inserir(array $dados): void
    {
        $agente = $this->agentes->interpretar($dados['user_agent']);
        // Sempre em UTC, para a trilha ter uma só ordem no tempo; a tela converte.
        $ocorridoEm = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(DATE_ATOM);

        try {
            $this->garantirEsquema();
            $stmt = $this->connection->pdo()->prepare(
                'INSERT INTO registros_auditoria
                    (ocorrido_em, tipo, usuario, usuario_id, ip, sistema_operacional,
                     navegador, dispositivo, modulo, operacao, alvo, descricao, user_agent, detalhes)
                 VALUES
                    (:ocorrido_em, :tipo, :usuario, :usuario_id, :ip, :so,
                     :navegador, :dispositivo, :modulo, :operacao, :alvo, :descricao, :user_agent, :detalhes)'
            );
            $stmt->execute([
                'ocorrido_em' => $ocorridoEm,
                'tipo' => $dados['tipo'],
                'usuario' => $dados['usuario'],
                'usuario_id' => $dados['usuario_id'],
                'ip' => $dados['ip'],
                'so' => $agente['so'],
                'navegador' => $agente['navegador'],
                'dispositivo' => $agente['dispositivo'],
                'modulo' => $dados['modulo'],
                'operacao' => $dados['operacao'],
                'alvo' => $dados['alvo'],
                'descricao' => $dados['descricao'],
                'user_agent' => $dados['user_agent'],
                'detalhes' => json_encode($dados['detalhes'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        } catch (Throwable $e) {
            // Nunca quebrar a resposta ao usuário por causa da auditoria; mas também
            // não perder o fato: espelha no arquivo, de onde pode ser reprocessado.
            $this->espelhoArquivo->registrar(
                '[FALHA AO GRAVAR NO BANCO DE AUDITORIA] ' . $dados['descricao'],
                $dados['detalhes'] + ['erro' => $e->getMessage(), 'usuario' => $dados['usuario']],
            );

            return;
        }

        // Espelho em arquivo (rede de segurança / conveniência de dev).
        $this->espelhoArquivo->registrar($dados['descricao'], [
            'tipo' => $dados['tipo'],
            'usuario' => $dados['usuario'],
            'modulo' => $dados['modulo'],
            'operacao' => $dados['operacao'],
            'ip' => $dados['ip'],
        ]);
    }

    /**
     * @return array{0:string, 1:string, 2:string} [modulo, operacao, descricao legível]
     */
    private function descreverAcesso(string $metodo, string $caminho, int $status): array
    {
        $regras = [
            ['GET', '#^/$#', 'Site', 'Acesso', 'Abriu a página inicial.'],
            ['GET', '#^/entrar$#', 'Identidade', 'Login', 'Abriu a tela de login.'],
            ['POST', '#^/entrar$#', 'Identidade', 'Login', 'Enviou os dados para entrar.'],
            ['GET', '#^/sair$#', 'Identidade', 'Logout', 'Encerrou a sessão.'],
            ['GET', '#^/associados$#', 'Associados', 'Consulta', 'Consultou a lista de associados.'],
            ['GET', '#^/associados/novo$#', 'Associados', 'Cadastro', 'Abriu o formulário de novo associado.'],
            ['POST', '#^/associados$#', 'Associados', 'Cadastro', 'Enviou o cadastro de um associado.'],
            ['GET', '#^/associados/\d+/editar$#', 'Associados', 'Edição', 'Abriu a edição de um associado.'],
            ['GET', '#^/associados/\d+$#', 'Associados', 'Consulta de dados pessoais', 'Consultou a ficha de um associado.'],
            ['POST', '#^/associados/\d+/excluir$#', 'Associados', 'Exclusão', 'Excluiu um associado.'],
            ['POST', '#^/associados/\d+$#', 'Associados', 'Edição', 'Enviou a alteração de um associado.'],
            ['GET', '#^/portal$#', 'Portal', 'Consulta de dados pessoais', 'Consultou o próprio painel do associado.'],
            ['POST', '#^/portal/inscricoes/\d+/pagar$#', 'Pagamentos', 'Pagamento', 'Pediu para pagar a taxa de uma inscrição.'],
            ['GET', '#^/inscricao/[^/]+$#', 'Inscricoes', 'Consulta de dados pessoais', 'Consultou o comprovante de uma inscrição de convidado.'],
            ['POST', '#^/inscricao/[^/]+/pagar$#', 'Pagamentos', 'Pagamento', 'Pediu para pagar a taxa de uma inscrição de convidado.'],
            ['POST', '#^/pagamentos/aviso$#', 'Pagamentos', 'Aviso do provedor', 'Enviou um aviso de pagamento ao sistema.'],
            ['GET', '#^/gestao/eventos/\d+/pagamentos$#', 'Pagamentos', 'Consulta', 'Consultou os pagamentos de um evento.'],
            ['GET', '#^/auditoria$#', 'Auditoria', 'Consulta', 'Consultou a trilha de auditoria.'],
        ];

        foreach ($regras as [$m, $padrao, $modulo, $operacao, $descricao]) {
            if ($metodo === $m && preg_match($padrao, $caminho) === 1) {
                return [$modulo, $operacao, $this->comResultado($descricao, $status)];
            }
        }

        return [
            $this->moduloDoPath($caminho),
            'Acesso',
            $status >= 400
                ? $this->comResultado(sprintf('Acessou %s %s.', $metodo, $caminho), $status)
                : sprintf('Acessou %s %s (status %d).', $metodo, $caminho, $status),
        ];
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

    private function moduloDoPath(string $caminho): string
    {
        $segmento = strtok(ltrim($caminho, '/'), '/');

        return $segmento === false ? 'Site' : ucfirst($segmento);
    }

    private function moduloDoNamespace(string $classe): string
    {
        if (preg_match('#^Clube\\\\Modules\\\\([^\\\\]+)\\\\#', $classe, $m) === 1) {
            return $m[1];
        }

        return 'Núcleo';
    }

    private function operacaoDoEvento(string $classe): string
    {
        $curto = substr((string) strrchr($classe, '\\'), 1) ?: $classe;

        return match (true) {
            str_ends_with($curto, 'Cadastrado'), str_ends_with($curto, 'Criado') => 'Cadastro',
            str_ends_with($curto, 'Atualizado'), str_ends_with($curto, 'Alterado') => 'Edição',
            str_ends_with($curto, 'Excluido'), str_ends_with($curto, 'Removido') => 'Exclusão',
            default => $curto,
        };
    }
}
