<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

/**
 * O que cada pessoa tem cadastrado para provar quem é, por meio de autenticação.
 * Guarda hash ou chave pública, nunca o segredo em si.
 */
interface Credenciais
{
    /**
     * Segredo da credencial válida (não revogada) da pessoa neste meio.
     */
    public function segredo(int $usuarioId, string $meio): ?string;

    /**
     * Cria ou substitui a credencial única da pessoa neste meio. Volta a valer se
     * estava revogada.
     */
    public function definir(int $usuarioId, string $meio, string $segredo): void;

    public function revogar(int $usuarioId, string $meio): void;

    public function registrarUso(int $usuarioId, string $meio): void;
}
