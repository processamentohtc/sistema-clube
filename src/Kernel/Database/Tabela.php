<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\ForeignKeyConstraint\ReferentialAction;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Index\IndexType;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\DBAL\Types\Types;

/**
 * As colunas de uma tabela, com poucos tipos e nomes do projeto. Nada tem valor
 * padrão de horário: data e hora vêm sempre da aplicação (ADR 0007).
 */
final class Tabela
{
    public function __construct(
        private readonly string $nome,
        private readonly TableEditor $editor,
    ) {
    }

    /**
     * Identificador gerado pelo banco. É de 64 bits para qualquer inteiro do PHP caber.
     */
    public function id(): void
    {
        $this->editor->addColumn(
            Column::editor()->setUnquotedName('id')->setTypeName(Types::BIGINT)->setAutoincrement(true)->create()
        );
        $this->chavePrimaria('id');
    }

    public function texto(string $coluna, int $tamanho, bool $opcional = false, ?string $padrao = null): void
    {
        $this->coluna($coluna, Types::STRING, $opcional, $padrao, $tamanho);
    }

    public function textoLongo(string $coluna, bool $opcional = false): void
    {
        $this->coluna($coluna, Types::TEXT, $opcional);
    }

    /**
     * Inteiro de 64 bits; use também para dinheiro, em centavos.
     */
    public function inteiro(string $coluna, bool $opcional = false, ?int $padrao = null): void
    {
        $this->coluna($coluna, Types::BIGINT, $opcional, $padrao);
    }

    /**
     * Sim ou não. No SQL, compare com TRUE e FALSE, nunca com 1 e 0.
     */
    public function logico(string $coluna, ?bool $padrao = null): void
    {
        $this->coluna($coluna, Types::BOOLEAN, false, $padrao);
    }

    /**
     * Data e hora, sem fuso. Momentos registrados pelo sistema são gravados em UTC
     * com {@see Carimbo}; horários digitados (início de evento), na hora do clube.
     */
    public function dataHora(string $coluna, bool $opcional = false): void
    {
        $this->coluna($coluna, Types::DATETIME_IMMUTABLE, $opcional);
    }

    /**
     * Coluna que aponta para o id de outra tabela, já com índice.
     */
    public function referencia(string $coluna, string $tabela, bool $opcional = false, bool $excluirJunto = false): void
    {
        $this->coluna($coluna, Types::BIGINT, $opcional);
        $this->editor->addForeignKeyConstraint(
            ForeignKeyConstraint::editor()
                ->setUnquotedName("fk_{$this->nome}_{$coluna}")
                ->setUnquotedReferencingColumnNames($coluna)
                ->setUnquotedReferencedTableName($tabela)
                ->setUnquotedReferencedColumnNames('id')
                ->setOnDeleteAction($excluirJunto ? ReferentialAction::CASCADE : ReferentialAction::NO_ACTION)
                ->create()
        );
        $this->indice($coluna);
    }

    public function chavePrimaria(string $coluna, string ...$outras): void
    {
        $this->editor->addPrimaryKeyConstraint(
            PrimaryKeyConstraint::editor()->setUnquotedColumnNames($coluna, ...$outras)->create()
        );
    }

    /**
     * Sem repetição. Valores nulos não contam: várias linhas podem tê-los.
     */
    public function unico(string $coluna, string ...$outras): void
    {
        $this->adicionarIndice('unq', IndexType::UNIQUE, $coluna, ...$outras);
    }

    public function indice(string $coluna, string ...$outras): void
    {
        $this->adicionarIndice('idx', IndexType::REGULAR, $coluna, ...$outras);
    }

    public function removerColuna(string $coluna): void
    {
        $this->editor->dropColumnByUnquotedName($coluna);
    }

    private function adicionarIndice(string $prefixo, IndexType $tipo, string $coluna, string ...$outras): void
    {
        $this->editor->addIndex(
            Index::editor()
                ->setUnquotedName(implode('_', [$prefixo, $this->nome, $coluna, ...$outras]))
                ->setType($tipo)
                ->setUnquotedColumnNames($coluna, ...$outras)
                ->create()
        );
    }

    private function coluna(
        string $nome,
        string $tipo,
        bool $opcional,
        string|int|bool|null $padrao = null,
        ?int $tamanho = null,
    ): void {
        $coluna = Column::editor()->setUnquotedName($nome)->setTypeName($tipo)->setNotNull(!$opcional);
        if ($padrao !== null) {
            $coluna->setDefaultValue($padrao);
        }
        if ($tamanho !== null) {
            $coluna->setLength($tamanho);
        }
        $this->editor->addColumn($coluna->create());
    }
}
