<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

use Clube\Shared\Pagina;

/**
 * As contas, inclusive as desativadas. Nenhuma é apagada: a auditoria se refere a elas.
 */
interface UsuarioRepository
{
    /**
     * Grava a conta e os papéis dela.
     *
     * @return int o id
     */
    public function salvar(Usuario $usuario): int;

    public function porId(int $id): ?Usuario;

    public function doAssociado(int $associadoId): ?Usuario;

    /**
     * Por nome ou e-mail, em ordem alfabética.
     *
     * @return Pagina<Usuario>
     */
    public function procurar(string $termo, int $pagina): Pagina;

    public function emailEmUso(string $email, ?int $exceto = null): bool;
}
