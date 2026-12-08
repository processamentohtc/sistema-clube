<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Clube\Kernel\Auth\TokenAuth;
use Clube\Kernel\Support\Relogio;
use Doctrine\DBAL\Connection as DbalConnection;
use Doctrine\DBAL\ParameterType;
use Psr\Clock\ClockInterface;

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

    /**
     * @param array{memory_cost?:int, time_cost?:int} $opcoesDaSenha custo do cálculo; os testes usam o mínimo
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly TokenAuth $tokens,
        private readonly ClockInterface $relogio = new Relogio(),
        private readonly array $opcoesDaSenha = [],
    ) {
    }

    /**
     * @return list<string>
     */
    public function run(): array
    {
        $db = $this->connection->db();
        $mensagens = [];

        foreach (self::PERMISSOES as $nome => $descricao) {
            $this->garantirLinha($db, 'permissoes', 'nome', $nome, ['descricao' => $descricao]);
        }

        // Auditoria é SENSÍVEL: fica só no Administrador, não na Secretaria.
        $this->garantirLinha($db, 'permissoes', 'nome', 'auditoria.ver', ['descricao' => 'Consultar a trilha de auditoria']);

        $admPapelId = $this->garantirPapel($db, 'Administrador', 'Acesso total ao sistema');
        $secPapelId = $this->garantirPapel($db, 'Secretaria', 'Atendimento e cadastro de associados');
        foreach (array_keys(self::PERMISSOES) as $permissao) {
            $this->vincularPermissaoAoPapel($db, $secPapelId, $permissao);
        }
        $this->vincularPermissaoAoPapel($db, $admPapelId, 'auditoria.ver');
        $mensagens[] = 'Permissões e papéis garantidos.';

        $mensagens[] = $this->garantirAdmin($db, $admPapelId);

        foreach (['Titular', 'Familiar', 'Temporário'] as $categoria) {
            $this->garantirLinha($db, 'categorias_associacao', 'nome', $categoria, []);
        }
        $mensagens[] = 'Categorias de associação garantidas (Titular, Familiar, Temporário).';

        $associadoId = $this->garantirAssociadoDemo($db, $this->idPor($db, 'categorias_associacao', 'nome', 'Titular'));
        $mensagens[] = $this->garantirUsuarioPortal($db, $associadoId);

        $mensagens[] = $this->garantirIntegracaoApi($db);

        $mensagens[] = $this->garantirEventoDemo($db);

        return $mensagens;
    }

    private function garantirEventoDemo(DbalConnection $db): string
    {
        $titulo = 'Torneio de Verão';
        $id = $this->idPor($db, 'eventos', 'titulo', $titulo);
        if ($id !== null) {
            return 'Evento de demonstração já existente.';
        }

        $db->insert('eventos', [
            'titulo' => $titulo,
            'descricao' => 'Abertura da temporada com jogos por categoria, confraternização e premiação.',
            'local' => 'Quadras centrais do clube',
            'inicio_em' => (new \DateTimeImmutable('+30 days 09:00'))->format('Y-m-d H:i:s'),
            'inscricoes_ate' => (new \DateTimeImmutable('+25 days 23:59'))->format('Y-m-d H:i:s'),
            'vagas' => 32,
            'taxa_associado' => 5000,  // R$ 50,00 em centavos
            'taxa_convidado' => 8000,  // R$ 80,00 em centavos
            'situacao' => 'publicado',
            'criado_em' => $this->agora(),
        ]);

        return 'Evento de demonstração garantido (Torneio de Verão, publicado).';
    }

    private function garantirIntegracaoApi(DbalConnection $db): string
    {
        // Papel "Integração": só leitura de associados (ajuste conforme a necessidade).
        $papelId = $this->garantirPapel($db, 'Integração', 'Conta de serviço para a API (somente leitura)');
        $this->vincularPermissaoAoPapel($db, $papelId, 'associados.ver');

        // Usuário de serviço: operacional (acessa a área interna via API), sem senha útil.
        $id = $this->idPor($db, 'usuarios', 'email', self::INTEGRACAO_EMAIL);
        if ($id === null) {
            // Sem credencial de pessoa: só entra por token de API.
            $id = $this->criarUsuario($db, 'Integração (API)', self::INTEGRACAO_EMAIL, null);
        }
        $this->vincularUsuarioAoPapel($db, $papelId, $id);

        // Token de DESENVOLVIMENTO conhecido (idempotente). Troque/gere em produção.
        $this->tokens->registrarComValor($id, 'Token de desenvolvimento', self::INTEGRACAO_TOKEN);

        return sprintf('Conta e token de integração (API) garantidos (%s).', self::INTEGRACAO_EMAIL);
    }

    private function garantirAssociadoDemo(DbalConnection $db, ?int $categoriaId): int
    {
        $id = $this->idPor($db, 'associados', 'cpf', '52998224725');
        if ($id !== null) {
            return $id;
        }

        $db->insert('associados', [
            'nome' => 'Carlos Andrade',
            'cpf' => '52998224725',
            'email' => 'carlos@exemplo.com',
            'categoria_id' => $categoriaId,
            'situacao' => 'ativo',
            'consentimento_em' => $this->agora(),
            'criado_em' => $this->agora(),
        ]);

        return (int) $db->lastInsertId();
    }

    private function garantirUsuarioPortal(DbalConnection $db, int $associadoId): string
    {
        $id = $this->idPor($db, 'usuarios', 'email', self::PORTAL_EMAIL);
        if ($id === null) {
            $this->criarUsuario($db, 'Carlos Andrade', self::PORTAL_EMAIL, self::PORTAL_SENHA, operacional: false, associadoId: $associadoId);
        } else {
            $db->update(
                'usuarios',
                ['associado_id' => $associadoId, 'operacional' => false],
                ['id' => $id],
                ['operacional' => ParameterType::BOOLEAN],
            );
        }

        return sprintf('Usuário de portal garantido (%s).', self::PORTAL_EMAIL);
    }

    /**
     * @param array<string,mixed> $extras
     */
    private function garantirLinha(DbalConnection $db, string $tabela, string $coluna, string $valor, array $extras): int
    {
        $id = $this->idPor($db, $tabela, $coluna, $valor);
        if ($id !== null) {
            return $id;
        }

        $db->insert($tabela, [$coluna => $valor] + $extras);

        return (int) $db->lastInsertId();
    }

    private function garantirPapel(DbalConnection $db, string $nome, string $descricao): int
    {
        return $this->garantirLinha($db, 'papeis', 'nome', $nome, ['descricao' => $descricao]);
    }

    private function vincularPermissaoAoPapel(DbalConnection $db, int $papelId, string $permissao): void
    {
        $permissaoId = $this->idPor($db, 'permissoes', 'nome', $permissao);
        if ($permissaoId === null) {
            return;
        }

        $this->garantirVinculo($db, 'permissao_papel', ['permissao_id' => $permissaoId, 'papel_id' => $papelId]);
    }

    private function vincularUsuarioAoPapel(DbalConnection $db, int $papelId, int $usuarioId): void
    {
        $this->garantirVinculo($db, 'papel_usuario', ['papel_id' => $papelId, 'usuario_id' => $usuarioId]);
    }

    /**
     * @param non-empty-array<string,int> $chaves
     */
    private function garantirVinculo(DbalConnection $db, string $tabela, array $chaves): void
    {
        $condicao = implode(' AND ', array_map(static fn (string $c): string => $c . ' = ?', array_keys($chaves)));
        $sql = sprintf('SELECT COUNT(*) FROM %s WHERE %s', $tabela, $condicao);
        if ((int) $db->fetchOne($sql, array_values($chaves)) === 0) {
            $db->insert($tabela, $chaves);
        }
    }

    private function criarUsuario(
        DbalConnection $db,
        string $nome,
        string $email,
        ?string $senha,
        bool $admin = false,
        bool $operacional = true,
        ?int $associadoId = null,
    ): int {
        $db->insert('usuarios', [
            'nome' => $nome,
            'email' => $email,
            'is_admin' => $admin,
            'operacional' => $operacional,
            'associado_id' => $associadoId,
            'ativo' => true,
            'criado_em' => $this->agora(),
        ], [
            'is_admin' => ParameterType::BOOLEAN,
            'operacional' => ParameterType::BOOLEAN,
            'ativo' => ParameterType::BOOLEAN,
        ]);
        $id = (int) $db->lastInsertId();

        if ($senha !== null) {
            $db->insert('credenciais', [
                'usuario_id' => $id,
                'meio' => 'senha',
                'identificador' => (string) $id,
                'segredo' => password_hash($senha, PASSWORD_ARGON2ID, $this->opcoesDaSenha),
                'criada_em' => $this->agora(),
            ]);
        }

        return $id;
    }

    private function agora(): string
    {
        return Carimbo::gravar($this->relogio->now());
    }

    private function garantirAdmin(DbalConnection $db, int $papelId): string
    {
        $id = $this->idPor($db, 'usuarios', 'email', self::ADMIN_EMAIL);
        if ($id === null) {
            $id = $this->criarUsuario($db, self::ADMIN_NOME, self::ADMIN_EMAIL, self::ADMIN_SENHA, admin: true);
        }
        $this->vincularUsuarioAoPapel($db, $papelId, $id);

        return sprintf('Usuário admin garantido (%s).', self::ADMIN_EMAIL);
    }

    private function idPor(DbalConnection $db, string $tabela, string $coluna, string $valor): ?int
    {
        $id = $db->fetchOne(sprintf('SELECT id FROM %s WHERE %s = ?', $tabela, $coluna), [$valor]);

        return $id === false ? null : (int) $id;
    }
}
