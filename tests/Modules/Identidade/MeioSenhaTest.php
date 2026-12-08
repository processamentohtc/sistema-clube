<?php

declare(strict_types=1);

namespace Clube\Tests\Modules\Identidade;

use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\ResultadoDaVerificacao;
use Clube\Kernel\Auth\TentativaDeAcesso;
use Clube\Modules\Identidade\Infrastructure\MeioSenha;

final class MeioSenhaTest extends ContratoDoMeioTestCase
{
    protected function criarMeio(): MeioDeAutenticacao
    {
        return new MeioSenha($this->contas, $this->credenciais);
    }

    protected function cadastrar(int $usuarioId): void
    {
        $this->credenciais->definir($usuarioId, 'senha', password_hash("senha de {$usuarioId}", PASSWORD_BCRYPT, ['cost' => 4]));
    }

    protected function prova(int $usuarioId, ?ResultadoDaVerificacao $etapa): array
    {
        return ['email' => (string) $this->contas->email($usuarioId), 'senha' => "senha de {$usuarioId}"];
    }

    public function testHashAntigoERenovadoNoPrimeiroUso(): void
    {
        $id = (int) $this->contas->idPorEmail('ana@clube.test');
        $meio = new MeioSenha($this->contas, $this->credenciais);

        self::assertTrue($meio->verificar(new TentativaDeAcesso($this->prova($id, null)))->identificada);
        self::assertStringStartsWith('$argon2id$', (string) $this->credenciais->segredo($id, 'senha'));
        self::assertTrue($meio->verificar(new TentativaDeAcesso($this->prova($id, null)))->identificada);
    }

    public function testEmailNaoDiferenciaMaiusculas(): void
    {
        $id = (int) $this->contas->idPorEmail('ana@clube.test');
        $meio = new MeioSenha($this->contas, $this->credenciais);

        $tentativa = new TentativaDeAcesso(['email' => 'Ana@Clube.TEST', 'senha' => "senha de {$id}"]);
        self::assertSame($id, $meio->verificar($tentativa)->usuarioId);
    }
}
