<?php

declare(strict_types=1);

namespace Clube\Kernel\Database;

use Doctrine\DBAL\Connection as DbalConnection;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\DBAL\Types\BooleanType;

/**
 * Descreve mudanças de estrutura sem falar a língua de um banco específico; o
 * SQL certo sai do DBAL. As migrations conhecem só esta classe e {@see Tabela}:
 * mudanças na biblioteca não obrigam a reescrever migrations antigas.
 */
final class Esquema
{
    private readonly Schema $antes;
    private Schema $depois;

    public function __construct(private readonly DbalConnection $db)
    {
        $this->antes = $db->createSchemaManager()->introspectSchema();
        $this->depois = $this->antes;
    }

    /**
     * @param \Closure(Tabela): void $definir
     */
    public function criar(string $nome, \Closure $definir): void
    {
        $opcoes = $this->db->createSchemaManager()->createSchemaConfig()->getDefaultTableOptions();
        $editor = Table::editor()->setUnquotedName($nome)->setOptions($opcoes);
        $definir(new Tabela($nome, $editor));
        $this->depois = $this->depois->edit()->addTable($editor->create())->create();
    }

    /**
     * @param \Closure(Tabela): void $mudar
     */
    public function alterar(string $nome, \Closure $mudar): void
    {
        $this->depois = $this->depois->edit()
            ->modifyTableByUnquotedName($nome, static function (TableEditor $editor) use ($nome, $mudar): void {
                $mudar(new Tabela($nome, $editor));
            })
            ->create();
    }

    public function remover(string $nome): void
    {
        $this->depois = $this->depois->edit()->dropTableByUnquotedName($nome)->create();
    }

    public function existe(string $nome): bool
    {
        return $this->antes->hasTable($nome);
    }

    /**
     * @return list<string>
     */
    public function tabelas(): array
    {
        return array_map(
            static fn (Table $tabela): string => $tabela->getObjectName()->getUnqualifiedName()->getValue(),
            $this->antes->getTables(),
        );
    }

    /**
     * Uma tabela só depois daquelas para as quais aponta: a ordem em que dá para preenchê-las.
     *
     * @return array<string, array{logicas:list<string>, numerada:bool}> tabela => colunas de sim ou não; se o id é gerado pelo banco
     */
    public function tabelasEmOrdem(): array
    {
        $faltam = [];
        foreach ($this->antes->getTables() as $tabela) {
            $faltam[$tabela->getObjectName()->getUnqualifiedName()->getValue()] = $tabela;
        }

        $ordem = [];
        while ($faltam !== []) {
            $prontas = array_filter($faltam, static fn (Table $t): bool => array_filter(
                $t->getForeignKeys(),
                static fn (ForeignKeyConstraint $fk): bool => isset($faltam[$fk->getReferencedTableName()->getUnqualifiedName()->getValue()]),
            ) === []);
            if ($prontas === []) {
                throw new \LogicException('Tabelas que apontam umas para as outras em círculo: ' . implode(', ', array_keys($faltam)));
            }
            foreach ($prontas as $nome => $tabela) {
                $logicas = [];
                $numerada = false;
                foreach ($tabela->getColumns() as $coluna) {
                    $nomeDaColuna = $coluna->getObjectName()->getIdentifier()->getValue();
                    if ($coluna->getType() instanceof BooleanType) {
                        $logicas[] = $nomeDaColuna;
                    }
                    $numerada = $numerada || ($nomeDaColuna === 'id' && $coluna->getAutoincrement());
                }
                $ordem[$nome] = ['logicas' => $logicas, 'numerada' => $numerada];
                unset($faltam[$nome]);
            }
        }

        return $ordem;
    }

    public function aplicar(): void
    {
        $diferenca = $this->db->createSchemaManager()->createComparator()->compareSchemas($this->antes, $this->depois);
        foreach ($this->db->getDatabasePlatform()->getAlterSchemaSQL($diferenca) as $sql) {
            $this->db->executeStatement($sql);
        }
    }
}
