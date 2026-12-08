<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Auth\TokenAuth;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Module\DadosDeDemonstracao;
use Clube\Kernel\Rbac\Papel;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\Credenciais;
use Clube\Modules\Identidade\Domain\PapelRepository;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;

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
        private readonly UsuarioRepository $usuarios,
        private readonly PapelRepository $papeis,
        private readonly Contas $contas,
        private readonly Credenciais $credenciais,
        private readonly AssociadoRepository $associados,
        private readonly TokenAuth $tokens,
        private readonly Config $config,
    ) {
    }

    public function ordem(): int
    {
        return 20; // depois do associado, que é o dono da conta do portal
    }

    public function criar(): string
    {
        $this->conta(new Usuario(null, 'Administrador', self::ADMIN_EMAIL, administrador: true), self::ADMIN_SENHA);

        foreach ($this->associados->todos() as $associado) {
            if ($associado->cpf()->valor() === self::PORTAL_CPF) {
                $this->conta(new Usuario(null, $associado->nome(), self::PORTAL_EMAIL, associadoId: $associado->id()), self::PORTAL_SENHA);
            }
        }

        // Sem senha: só entra por token.
        $papeis = [];
        foreach ($this->papeis->todos() as $papel) {
            if ($papel->nome === Papel::Integracao->value && $papel->id !== null) {
                $papeis[] = $papel->id;
            }
        }
        $integracao = $this->conta(new Usuario(null, 'Integração (API)', self::INTEGRACAO_EMAIL, papeis: $papeis), null);
        $this->tokens->registrarComValor($integracao, 'Token de desenvolvimento', self::INTEGRACAO_TOKEN);

        return sprintf('Contas garantidas: %s, %s e %s.', self::ADMIN_EMAIL, self::PORTAL_EMAIL, self::INTEGRACAO_EMAIL);
    }

    private function conta(Usuario $usuario, #[\SensitiveParameter] ?string $senha): int
    {
        $id = $this->contas->idPorEmail($usuario->email);
        if ($id !== null) {
            return $id;
        }

        $id = $this->usuarios->salvar($usuario);
        if ($senha !== null) {
            // Os testes criam estas contas centenas de vezes: lá, o cálculo é o mais leve.
            $custo = $this->config->get('app.env') === 'testing' ? ['memory_cost' => 8, 'time_cost' => 1] : [];
            $this->credenciais->definir($id, MeioSenha::NOME, password_hash($senha, PASSWORD_ARGON2ID, $custo));
        }

        return $id;
    }
}
