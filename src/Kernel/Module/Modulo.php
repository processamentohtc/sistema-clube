<?php

declare(strict_types=1);

namespace Clube\Kernel\Module;

use Clube\Kernel\Events\EventDispatcher;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Rbac\Permissao;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Command\Command;

/**
 * Um módulo, inteiro na própria pasta (ADR 0018). O núcleo nunca o conhece pelo nome.
 *
 * INSTALADO (a pasta existe em src/Modules): valem as tabelas (migrations/), as telas
 * (telas/), as ligações e as permissões. Os outros módulos podem usar o domínio dele.
 *
 * LIGADO (está em config/modulos.php): register() roda, e aparecem rotas, menu e avisos.
 * Desligar some com as telas e não quebra ninguém, porque os contratos continuam lá.
 *
 * Crie um com: php bin/console modulo:criar
 */
abstract class Modulo
{
    /**
     * O nome da pasta: "Setores" para SetoresModule.
     */
    final public function nome(): string
    {
        return substr((string) strrchr(static::class, '\\'), 1, -strlen('Module'));
    }

    /**
     * Como as pessoas leem o nome do módulo. Troque se tiver acento ou mais de uma palavra.
     */
    public function titulo(): string
    {
        return $this->nome();
    }

    /**
     * Rotas, itens de menu, avisos e reações a eventos de outros módulos.
     */
    abstract public function register(
        RouteCollector $routes,
        EventDispatcher $events,
        ContainerInterface $container,
    ): void;

    /**
     * Quem cumpre cada contrato: [SetorRepository::class => SqlSetorRepository::class]. Se a
     * escolha depende de algo, uma função; os parâmetros dela são preenchidos pelo container.
     *
     * @return array<class-string, class-string|\Closure>
     */
    public function ligacoes(): array
    {
        return [];
    }

    /**
     * Gravadas no banco por db:migrate.
     *
     * @return list<Permissao>
     */
    public function permissoes(): array
    {
        return [];
    }

    /**
     * Comandos do módulo em bin/console.
     *
     * @return list<class-string<Command>>
     */
    public function comandos(): array
    {
        return [];
    }

    /**
     * Dados fictícios para desenvolver, criados por db:seed. O que o clube precisa de
     * verdade desde o primeiro dia vai em uma migration, não aqui.
     *
     * @return class-string<DadosDeDemonstracao>|null
     */
    public function demonstracao(): ?string
    {
        return null;
    }
}
