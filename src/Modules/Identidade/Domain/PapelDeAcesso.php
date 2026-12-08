<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Domain;

/**
 * Um conjunto de permissões com nome, como "Secretaria". Dá-se o papel à pessoa, nunca a
 * permissão solta.
 */
final readonly class PapelDeAcesso
{
    public const int NOME_MAXIMO = 60;
    public const int DESCRICAO_MAXIMA = 200;

    public string $nome;

    /**
     * @param list<string> $permissoes nomes, como setores.editar
     */
    public function __construct(
        public ?int $id,
        string $nome,
        public ?string $descricao = null,
        public array $permissoes = [],
    ) {
        $this->nome = trim($nome);
        if ($this->nome === '' || mb_strlen($this->nome) > self::NOME_MAXIMO) {
            throw new \DomainException('Informe um nome curto para o papel.');
        }
    }
}
