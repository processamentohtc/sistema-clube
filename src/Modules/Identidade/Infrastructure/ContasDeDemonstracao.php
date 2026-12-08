<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Auth\TokenAuth;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Module\DadosDeDemonstracao;
use Clube\Kernel\Rbac\Papel;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Identidade\Domain\Contas;
use Doctrine\DBAL\ParameterType;
use Psr\Clock\ClockInterface;

/**
 * As contas para entrar em DESENVOLVIMENTO, com senhas conhecidas. Ficam só aqui, de
 * propósito. O Seeder se recusa a criá-las fora de APP_ENV=local ou testing.
 */
final class ContasDeDemonstracao implements DadosDeDemonstracao
{
    private const string ADMIN_EMAIL = 'admin@clube.test';
    private const string ADMIN_SENHA = 'admin123';

    // Associado que entra no portal.
    private const string PORTAL_EMAIL = 'carlos@clube.test';
    private const string PORTAL_SENHA = 'portal123';
    private const string PORTAL_CPF = '52998224725';

    // Conta de serviço da API, com um token fixo. De verdade, gere um: php bin/console api:token
    private const string INTEGRACAO_EMAIL = 'integracao@clube.test';
    private const string INTEGRACAO_TOKEN = 'clube_devtoken_000000000000000000000000000000';

    public function __construct(
        private readonly Connection $connection,
        private readonly Contas $contas,
        private readonly AssociadoRepository $associados,
        private readonly TokenAuth $tokens,
        private readonly Config $config,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function ordem(): int
    {
        return 20; // depois do associado, que é o dono da conta do portal
    }

    public function criar(): string
    {
        $this->conta('Administrador', self::ADMIN_EMAIL, self::ADMIN_SENHA, Papel::Administrador);

        foreach ($this->associados->todos() as $associado) {
            if ($associado->cpf()->valor() === self::PORTAL_CPF) {
                $this->conta($associado->nome(), self::PORTAL_EMAIL, self::PORTAL_SENHA, null, $associado->id());
            }
        }

        // Sem senha: só entra por token.
        $integracao = $this->conta('Integração (API)', self::INTEGRACAO_EMAIL, null, Papel::Integracao);
        $this->tokens->registrarComValor($integracao, 'Token de desenvolvimento', self::INTEGRACAO_TOKEN);

        return sprintf('Contas garantidas: %s, %s e %s.', self::ADMIN_EMAIL, self::PORTAL_EMAIL, self::INTEGRACAO_EMAIL);
    }

    private function conta(
        string $nome,
        string $email,
        #[\SensitiveParameter] ?string $senha,
        ?Papel $papel,
        ?int $associadoId = null,
    ): int {
        $id = $this->contas->idPorEmail($email);
        if ($id !== null) {
            return $id;
        }

        $db = $this->connection->db();
        $agora = Carimbo::gravar($this->relogio->now());
        $db->insert('usuarios', [
            'nome' => $nome,
            'email' => $email,
            'is_admin' => $papel === Papel::Administrador,
            'operacional' => $associadoId === null,
            'associado_id' => $associadoId,
            'ativo' => true,
            'criado_em' => $agora,
        ], [
            'is_admin' => ParameterType::BOOLEAN,
            'operacional' => ParameterType::BOOLEAN,
            'ativo' => ParameterType::BOOLEAN,
        ]);
        $id = (int) $db->lastInsertId();

        if ($papel !== null) {
            $db->insert('papel_usuario', [
                'papel_id' => (int) $db->fetchOne('SELECT id FROM papeis WHERE nome = ?', [$papel->value]),
                'usuario_id' => $id,
            ]);
        }
        if ($senha !== null) {
            // Os testes criam estas contas centenas de vezes: lá, o cálculo é o mais leve.
            $custo = $this->config->get('app.env') === 'testing' ? ['memory_cost' => 8, 'time_cost' => 1] : [];
            $db->insert('credenciais', [
                'usuario_id' => $id,
                'meio' => MeioSenha::NOME,
                'identificador' => (string) $id,
                'segredo' => password_hash($senha, PASSWORD_ARGON2ID, $custo),
                'criada_em' => $agora,
            ]);
        }

        return $id;
    }
}
