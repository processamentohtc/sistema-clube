<?php

declare(strict_types=1);

namespace Clube\Kernel\Tarefas;

use Psr\Container\ContainerInterface;

/**
 * As tarefas que o sistema sabe fazer. Cada módulo acrescenta as suas em register():
 *
 *     $container->get(RegistroDeTarefas::class)->registrar('mensalidades.atualizar', AtualizarMensalidades::class, cadaMinutos: 60);
 *
 * Com o módulo desligado, as tarefas dele esperam na fila.
 */
final class RegistroDeTarefas
{
    /** @var array<string,class-string<Tarefa>> */
    private array $tarefas = [];

    /** @var array<string,int> nome => de quantos em quantos minutos */
    private array $rotinas = [];

    public function __construct(private readonly ContainerInterface $container)
    {
    }

    /**
     * @param class-string<Tarefa> $classe
     * @param int|null $cadaMinutos roda sozinha, de tempos em tempos; nulo, só quando alguém a põe na Fila
     */
    public function registrar(string $nome, string $classe, ?int $cadaMinutos = null): void
    {
        $this->tarefas[$nome] = $classe;
        if ($cadaMinutos !== null) {
            $this->rotinas[$nome] = $cadaMinutos;
        }
    }

    /**
     * @return list<string>
     */
    public function nomes(): array
    {
        return array_keys($this->tarefas);
    }

    /**
     * @return array<string,int>
     */
    public function rotinas(): array
    {
        return $this->rotinas;
    }

    public function criar(string $nome): Tarefa
    {
        return $this->container->get($this->tarefas[$nome] ?? throw new \InvalidArgumentException("Tarefa desconhecida: {$nome}."));
    }

    public function titulo(string $nome): string
    {
        return isset($this->tarefas[$nome]) ? $this->criar($nome)->titulo() : $nome;
    }
}
