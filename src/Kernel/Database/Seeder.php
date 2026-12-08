<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Clube\Kernel\Auth\TokenAuth;
use PDO;

/**
 * Popula dados iniciais, de forma idempotente (pode rodar várias vezes).
 *
 * Credenciais de DESENVOLVIMENTO do admin ficam nas constantes abaixo —
 * registradas aqui (não em conversa) de propósito. Troque em produção.
 */
final class Seeder
{
    private const ADMIN_EMAIL = 'admin@clube.test';
    private const ADMIN_SENHA = 'admin123';
    private const ADMIN_NOME = 'Administrador';

    // Usuário de portal de demonstração (associado externo), para testar o portal.
    private const PORTAL_EMAIL = 'carlos@clube.test';
    private const PORTAL_SENHA = 'portal123';

    // Conta de serviço para a API (integração máquina-a-máquina) e um token
    // de DESENVOLVIMENTO conhecido, para testar a API sem gerar um na hora.
    // Em produção, NUNCA use um token fixo: gere com `php bin/console api:token`.
    private const INTEGRACAO_EMAIL = 'integracao@clube.test';
    private const INTEGRACAO_TOKEN = 'clube_devtoken_000000000000000000000000000000';

    /** @var array<string,string> permissão => descrição */
    private const PERMISSOES = [
        'associados.ver' => 'Ver associados',
        'associados.criar' => 'Cadastrar associados',
        'associados.editar' => 'Editar associados',
        'associados.excluir' => 'Excluir associados',
        'eventos.ver' => 'Ver eventos',
        'eventos.criar' => 'Criar eventos',
        'eventos.editar' => 'Editar eventos',
        'eventos.excluir' => 'Excluir eventos',
        'inscricoes.ver' => 'Ver inscrições em eventos',
        'pagamentos.ver' => 'Ver pagamentos de eventos',
    ];

    public function __construct(
        private readonly Connection $connection,
        private readonly TokenAuth $tokens,
    ) {
    }

    /**
     * @return list<string>
     */
    public function run(): array
    {
        $pdo = $this->connection->pdo();
        $mensagens = [];

        foreach (self::PERMISSOES as $nome => $descricao) {
            $this->garantirLinha($pdo, 'permissoes', 'nome', $nome, ['descricao' => $descricao]);
        }

        // Auditoria é SENSÍVEL: fica só no Administrador, não na Secretaria.
        $this->garantirLinha($pdo, 'permissoes', 'nome', 'auditoria.ver', ['descricao' => 'Consultar a trilha de auditoria']);

        $admPapelId = $this->garantirPapel($pdo, 'Administrador', 'Acesso total ao sistema');
        $secPapelId = $this->garantirPapel($pdo, 'Secretaria', 'Atendimento e cadastro de associados');
        foreach (array_keys(self::PERMISSOES) as $permissao) {
            $this->vincularPermissaoAoPapel($pdo, $secPapelId, $permissao);
        }
        $this->vincularPermissaoAoPapel($pdo, $admPapelId, 'auditoria.ver');
        $mensagens[] = 'Permissões e papéis garantidos.';

        $mensagens[] = $this->garantirAdmin($pdo, $admPapelId);

        foreach (['Titular', 'Familiar', 'Temporário'] as $categoria) {
            $this->garantirLinha($pdo, 'categorias_associacao', 'nome', $categoria, []);
        }
        $mensagens[] = 'Categorias de associação garantidas (Titular, Familiar, Temporário).';

        $associadoId = $this->garantirAssociadoDemo($pdo, $this->idPor($pdo, 'categorias_associacao', 'nome', 'Titular'));
        $mensagens[] = $this->garantirUsuarioPortal($pdo, $associadoId);

        $mensagens[] = $this->garantirIntegracaoApi($pdo);

        $mensagens[] = $this->garantirEventoDemo($pdo);

        return $mensagens;
    }

    private function garantirEventoDemo(PDO $pdo): string
    {
        $titulo = 'Torneio de Verão';
        $id = $this->idPor($pdo, 'eventos', 'titulo', $titulo);
        if ($id !== null) {
            return 'Evento de demonstração já existente.';
        }

        $stmt = $pdo->prepare(
            "INSERT INTO eventos (titulo, descricao, local, inicio_em, inscricoes_ate, vagas,
                                  taxa_associado, taxa_convidado, situacao)
             VALUES (:titulo, :descricao, :local, :inicio, :ate, :vagas, :tx_assoc, :tx_conv, 'publicado')"
        );
        $stmt->execute([
            'titulo' => $titulo,
            'descricao' => 'Abertura da temporada com jogos por categoria, confraternização e premiação.',
            'local' => 'Quadras centrais do clube',
            'inicio' => (new \DateTimeImmutable('+30 days 09:00'))->format('Y-m-d H:i:s'),
            'ate' => (new \DateTimeImmutable('+25 days 23:59'))->format('Y-m-d H:i:s'),
            'vagas' => 32,
            'tx_assoc' => 5000,  // R$ 50,00 em centavos
            'tx_conv' => 8000,   // R$ 80,00 em centavos
        ]);

        return 'Evento de demonstração garantido (Torneio de Verão, publicado).';
    }

    private function garantirIntegracaoApi(PDO $pdo): string
    {
        // Papel "Integração": só leitura de associados (ajuste conforme a necessidade).
        $papelId = $this->garantirPapel($pdo, 'Integração', 'Conta de serviço para a API (somente leitura)');
        $this->vincularPermissaoAoPapel($pdo, $papelId, 'associados.ver');

        // Usuário de serviço: operacional (acessa a área interna via API), sem senha útil.
        $id = $this->idPor($pdo, 'usuarios', 'email', self::INTEGRACAO_EMAIL);
        if ($id === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, senha_hash, is_admin, operacional, ativo)
                 VALUES (:nome, :email, :hash, 0, 1, 1)'
            );
            $stmt->execute([
                'nome' => 'Integração (API)',
                'email' => self::INTEGRACAO_EMAIL,
                // Sem login por senha: random forte, nunca usado para entrar.
                'hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_ARGON2ID),
            ]);
            $id = (int) $pdo->lastInsertId();
        }
        $pdo->prepare('INSERT OR IGNORE INTO papel_usuario (papel_id, usuario_id) VALUES (?, ?)')
            ->execute([$papelId, $id]);

        // Token de DESENVOLVIMENTO conhecido (idempotente). Troque/gere em produção.
        $this->tokens->registrarComValor($id, 'Token de desenvolvimento', self::INTEGRACAO_TOKEN);

        return sprintf('Conta e token de integração (API) garantidos (%s).', self::INTEGRACAO_EMAIL);
    }

    private function garantirAssociadoDemo(PDO $pdo, ?int $categoriaId): int
    {
        $id = $this->idPor($pdo, 'associados', 'cpf', '52998224725');
        if ($id !== null) {
            return $id;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO associados (nome, cpf, email, telefone, categoria_id, situacao, consentimento_em)
             VALUES (:nome, :cpf, :email, NULL, :categoria, :situacao, datetime('now'))"
        );
        $stmt->execute([
            'nome' => 'Carlos Andrade',
            'cpf' => '52998224725',
            'email' => 'carlos@exemplo.com',
            'categoria' => $categoriaId,
            'situacao' => 'ativo',
        ]);

        return (int) $pdo->lastInsertId();
    }

    private function garantirUsuarioPortal(PDO $pdo, int $associadoId): string
    {
        $id = $this->idPor($pdo, 'usuarios', 'email', self::PORTAL_EMAIL);
        if ($id === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, senha_hash, is_admin, operacional, associado_id, ativo)
                 VALUES (:nome, :email, :hash, 0, 0, :associado, 1)'
            );
            $stmt->execute([
                'nome' => 'Carlos Andrade',
                'email' => self::PORTAL_EMAIL,
                'hash' => password_hash(self::PORTAL_SENHA, PASSWORD_ARGON2ID),
                'associado' => $associadoId,
            ]);
        } else {
            $pdo->prepare('UPDATE usuarios SET associado_id = :associado, operacional = 0 WHERE id = :id')
                ->execute(['associado' => $associadoId, 'id' => $id]);
        }

        return sprintf('Usuário de portal garantido (%s).', self::PORTAL_EMAIL);
    }

    /**
     * @param array<string,mixed> $extras
     */
    private function garantirLinha(PDO $pdo, string $tabela, string $coluna, string $valor, array $extras): int
    {
        $id = $this->idPor($pdo, $tabela, $coluna, $valor);
        if ($id !== null) {
            return $id;
        }

        $colunas = array_merge([$coluna], array_keys($extras));
        $placeholders = array_map(static fn (string $c): string => ':' . $c, $colunas);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $tabela,
            implode(', ', $colunas),
            implode(', ', $placeholders),
        );
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge([$coluna => $valor], $extras));

        return (int) $pdo->lastInsertId();
    }

    private function garantirPapel(PDO $pdo, string $nome, string $descricao): int
    {
        return $this->garantirLinha($pdo, 'papeis', 'nome', $nome, ['descricao' => $descricao]);
    }

    private function vincularPermissaoAoPapel(PDO $pdo, int $papelId, string $permissao): void
    {
        $permissaoId = $this->idPor($pdo, 'permissoes', 'nome', $permissao);
        if ($permissaoId === null) {
            return;
        }

        $stmt = $pdo->prepare(
            'INSERT OR IGNORE INTO permissao_papel (permissao_id, papel_id) VALUES (?, ?)'
        );
        $stmt->execute([$permissaoId, $papelId]);
    }

    private function garantirAdmin(PDO $pdo, int $papelId): string
    {
        $id = $this->idPor($pdo, 'usuarios', 'email', self::ADMIN_EMAIL);
        if ($id === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, email, senha_hash, is_admin, operacional, ativo)
                 VALUES (:nome, :email, :hash, 1, 1, 1)'
            );
            $stmt->execute([
                'nome' => self::ADMIN_NOME,
                'email' => self::ADMIN_EMAIL,
                'hash' => password_hash(self::ADMIN_SENHA, PASSWORD_ARGON2ID),
            ]);
            $id = (int) $pdo->lastInsertId();
        }

        $vinculo = $pdo->prepare(
            'INSERT OR IGNORE INTO papel_usuario (papel_id, usuario_id) VALUES (?, ?)'
        );
        $vinculo->execute([$papelId, $id]);

        return sprintf('Usuário admin garantido (%s).', self::ADMIN_EMAIL);
    }

    private function idPor(PDO $pdo, string $tabela, string $coluna, string $valor): ?int
    {
        $stmt = $pdo->prepare(sprintf('SELECT id FROM %s WHERE %s = ? LIMIT 1', $tabela, $coluna));
        $stmt->execute([$valor]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
