<?php

declare(strict_types=1);

namespace Clube\Kernel\Support;

use Clube\Kernel\Rbac\AccessControl;

/**
 * O menu, montado pelos módulos ligados: desligar um módulo tira os itens dele. Cada
 * pessoa vê só aonde pode ir. Isto é conforto, não segurança: quem barra o acesso é
 * sempre a rota.
 */
final class Navegacao
{
    public const string EQUIPE = 'equipe';
    public const string PORTAL = 'portal';

    /** @var array<string,list<ItemDeMenu>> */
    private array $itens = [self::EQUIPE => [], self::PORTAL => []];

    /** @var array<string,mixed>|null */
    private ?array $usuario = null;
    private string $caminho = '';

    public function __construct(private readonly AccessControl $rbac)
    {
    }

    /**
     * @param self::EQUIPE|self::PORTAL $menu
     */
    public function adicionar(string $menu, ItemDeMenu $item): void
    {
        $this->itens[$menu][] = $item;
    }

    /**
     * Quem está navegando e onde está, a cada requisição.
     *
     * @param array<string,mixed>|null $usuario
     */
    public function situar(?array $usuario, string $caminho): void
    {
        $this->usuario = $usuario;
        $this->caminho = $caminho;
    }

    /**
     * Para a tela oferecer só o que a pessoa pode fazer. Quem barra é sempre a rota.
     */
    public function pode(string $permissao): bool
    {
        return $this->rbac->allows($this->usuario, $permissao);
    }

    public function alguemEntrou(): bool
    {
        return $this->usuario !== null;
    }

    /**
     * Para onde a pessoa vai ao entrar: o primeiro item do menu dela.
     *
     * @param array<string,mixed> $usuario
     */
    public function inicioDe(array $usuario): string
    {
        $this->usuario = $usuario;

        return $this->itens(($usuario['operacional'] ?? false) === true ? self::EQUIPE : self::PORTAL)[0]['endereco'] ?? '/conta';
    }

    /**
     * @param self::EQUIPE|self::PORTAL $menu
     * @return list<array{rotulo:string, endereco:string, icone:string, atual:bool}>
     */
    public function itens(string $menu): array
    {
        $visiveis = array_values(array_filter(
            $this->itens[$menu],
            fn (ItemDeMenu $i): bool => $i->permissao === null || $this->pode($i->permissao),
        ));
        usort($visiveis, static fn (ItemDeMenu $a, ItemDeMenu $b): int => $a->ordem <=> $b->ordem);

        $atual = $this->atual($visiveis);

        return array_map(static fn (ItemDeMenu $i): array => [
            'rotulo' => $i->rotulo,
            'endereco' => $i->endereco,
            'icone' => $i->icone,
            'atual' => $i->endereco === $atual,
        ], $visiveis);
    }

    /**
     * O destino mais específico que contém a tela aberta: em /portal/eventos, "Eventos" e não "Início".
     *
     * @param list<ItemDeMenu> $itens
     */
    private function atual(array $itens): ?string
    {
        $atual = null;
        $escolhido = null;
        foreach ($itens as $item) {
            foreach ([$item->endereco, ...$item->tambem] as $endereco) {
                $contem = $this->caminho === $endereco || str_starts_with($this->caminho, $endereco . '/');
                if ($contem && strlen($endereco) > strlen((string) $atual)) {
                    $atual = $endereco;
                    $escolhido = $item->endereco;
                }
            }
        }

        return $escolhido;
    }
}
