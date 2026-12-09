<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

/**
 * Diz à pessoa, na próxima tela, que deu certo o que ela acabou de fazer:
 *
 *     $this->recados->deixar('Associado cadastrado.');
 *     return $this->redirecionar('/associados/' . $id);
 *
 * Aparece uma vez, no alto da tela para onde ela foi (layout). Fica preso a esse endereço:
 * outra aba aberta ao mesmo tempo não o mostra nem o faz sumir.
 */
final class Recados
{
    private string $aqui = '';

    /** @var array{tipo:string, texto:string}|null */
    private ?array $novo = null;

    public function __construct(private readonly SessionAuth $sessao)
    {
    }

    /**
     * @param 'certo'|'atencao' $tipo atenção: foi até onde dava, e a pessoa precisa saber
     */
    public function deixar(string $texto, string $tipo = 'certo'): void
    {
        $this->novo = ['tipo' => $tipo, 'texto' => $texto];
    }

    /**
     * O recado desta tela, que é então esquecido.
     *
     * @return array{tipo:string, texto:string}|null
     */
    public function tirar(): ?array
    {
        return $this->sessao->tirarRecado($this->aqui);
    }

    /**
     * Começo da requisição. Só o middleware Authenticate chama, assim como {@see entregar}.
     */
    public function situar(string $caminho): void
    {
        $this->aqui = $caminho;
        $this->novo = null;
    }

    /**
     * Fim da requisição: o recado segue para onde a pessoa foi mandada.
     */
    public function entregar(string $destino): void
    {
        if ($this->novo !== null && $destino !== '') {
            $this->sessao->guardarRecado((string) parse_url($destino, PHP_URL_PATH), $this->novo);
        }
        $this->novo = null;
    }
}
