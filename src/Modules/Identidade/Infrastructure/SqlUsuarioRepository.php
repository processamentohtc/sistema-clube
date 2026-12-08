<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Infrastructure;

use Clube\Kernel\Database\Carimbo;
use Clube\Kernel\Database\Connection;
use Clube\Kernel\Rbac\Papel;
use Clube\Modules\Identidade\Domain\Usuario;
use Clube\Modules\Identidade\Domain\UsuarioRepository;
use Clube\Shared\Pagina;
use Clube\Shared\TextoDeBusca;
use Doctrine\DBAL\ParameterType;
use Psr\Clock\ClockInterface;

/**
 * Quem é administrador tem a marca `is_admin` e também o papel de mesmo nome, usado pela
 * exigência de segundo fator. Os dois são gravados juntos, só aqui.
 */
final class SqlUsuarioRepository implements UsuarioRepository
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ClockInterface $relogio,
    ) {
    }

    public function salvar(Usuario $usuario): int
    {
        return $this->connection->db()->transactional(function () use ($usuario): int {
            $db = $this->connection->db();
            $colunas = [
                'nome' => $usuario->nome,
                'email' => $usuario->email,
                'busca' => TextoDeBusca::de($usuario->nome, $usuario->email),
                'associado_id' => $usuario->associadoId,
                'is_admin' => $usuario->administrador,
                'operacional' => $usuario->daEquipe(),
                'ativo' => $usuario->ativo,
            ];
            $tipos = array_fill_keys(['is_admin', 'operacional', 'ativo'], ParameterType::BOOLEAN);

            $id = $usuario->id;
            if ($id === null) {
                $db->insert('usuarios', $colunas + ['criado_em' => Carimbo::gravar($this->relogio->now())], $tipos);
                $id = (int) $db->lastInsertId();
            } else {
                $db->update('usuarios', $colunas, ['id' => $id], $tipos);
            }

            $db->delete('papel_usuario', ['usuario_id' => $id]);
            $papeis = $usuario->papeis;
            if ($usuario->administrador) {
                $papeis[] = (int) $db->fetchOne('SELECT id FROM papeis WHERE nome = ?', [Papel::Administrador->value]);
            }
            foreach ($papeis as $papel) {
                $db->insert('papel_usuario', ['papel_id' => $papel, 'usuario_id' => $id]);
            }

            return $id;
        });
    }

    public function porId(int $id): ?Usuario
    {
        return $this->um('id', $id);
    }

    public function doAssociado(int $associadoId): ?Usuario
    {
        return $this->um('associado_id', $associadoId);
    }

    public function procurar(string $termo, int $pagina): Pagina
    {
        $db = $this->connection->db();
        $onde = "FROM usuarios WHERE busca LIKE ? ESCAPE '!'";
        $trecho = TextoDeBusca::trecho($termo);
        $linhas = $db->fetchAllAssociative(
            sprintf('SELECT * %s ORDER BY busca, id LIMIT %d OFFSET %d', $onde, Pagina::POR_PAGINA, Pagina::inicio($pagina)),
            [$trecho],
        );

        return new Pagina(
            array_map($this->montar(...), $linhas),
            $pagina,
            (int) $db->fetchOne('SELECT COUNT(*) ' . $onde, [$trecho]),
        );
    }

    public function emailEmUso(string $email, ?int $exceto = null): bool
    {
        $id = $this->connection->db()->fetchOne('SELECT id FROM usuarios WHERE email = ?', [mb_strtolower($email)]);

        return $id !== false && (int) $id !== $exceto;
    }

    private function um(string $coluna, int $valor): ?Usuario
    {
        $linha = $this->connection->db()->fetchAssociative(
            sprintf('SELECT * FROM usuarios WHERE %s = ? ORDER BY id', $coluna),
            [$valor],
        );

        return $linha === false ? null : $this->montar($linha);
    }

    /**
     * @param array<string,mixed> $linha
     */
    private function montar(array $linha): Usuario
    {
        $papeis = $this->connection->db()->fetchFirstColumn(
            'SELECT p.id FROM papeis p JOIN papel_usuario pu ON pu.papel_id = p.id WHERE pu.usuario_id = ? AND p.nome <> ? ORDER BY p.id',
            [$linha['id'], Papel::Administrador->value],
        );

        return new Usuario(
            (int) $linha['id'],
            (string) $linha['nome'],
            (string) $linha['email'],
            (bool) $linha['is_admin'],
            $linha['associado_id'] !== null ? (int) $linha['associado_id'] : null,
            (bool) $linha['ativo'],
            array_map('intval', $papeis),
        );
    }
}
