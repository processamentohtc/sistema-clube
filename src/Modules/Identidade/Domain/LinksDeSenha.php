<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

/**
 * Links com que a própria pessoa cria a senha. Valem por pouco tempo e uma vez só, e cada
 * pessoa tem no máximo um. Guarda só o resumo (hash): quem ler o banco não consegue usá-los.
 */
interface LinksDeSenha
{
    /**
     * Substitui o anterior da mesma pessoa.
     *
     * @return string o código que vai no endereço; não pode ser lido de novo
     */
    public function criar(int $usuarioId, \DateTimeImmutable $validoAte): string;

    /**
     * @return int|null de quem é o link, se ainda vale
     */
    public function dono(#[\SensitiveParameter] string $codigo): ?int;

    /**
     * Gasta o link. Só a primeira chamada devolve o dono, mesmo com dois envios ao mesmo tempo.
     */
    public function usar(#[\SensitiveParameter] string $codigo): ?int;

    public function cancelar(int $usuarioId): void;
}
