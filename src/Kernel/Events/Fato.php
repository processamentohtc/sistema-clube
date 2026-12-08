<?php

declare(strict_types=1);

namespace Clube\Kernel\Events;

/**
 * Os detalhes de um fato para a auditoria:
 *
 *     Fato::sobre('Alterou', 'Associado', 3, 'Carlos Andrade', '/associados/3')
 *         ->mudando($antes->paraAuditoria(), $depois->paraAuditoria());
 *
 * Tudo em português, como as pessoas leem. Nunca senha, código ou credencial; CPF, só
 * mascarado.
 */
final readonly class Fato
{
    /**
     * @param string $acao verbo no passado: "Alterou", "Excluiu", "Inscreveu"
     * @param string $tipo o que é o registro: "Associado", "Evento"
     * @param string|null $endereco tela do registro, se houver
     * @param list<array{campo:string, antes:?string, depois:?string}> $mudancas só o que mudou
     */
    private function __construct(
        public string $acao,
        public string $tipo,
        public ?string $id,
        public string $nome,
        public ?string $endereco,
        public bool $sensivel = false,
        public array $mudancas = [],
        public ?string $justificativa = null,
    ) {
    }

    public static function sobre(string $acao, string $tipo, int|string|null $id, string $nome, ?string $endereco = null): self
    {
        return new self($acao, $tipo, $id === null ? null : (string) $id, $nome, $endereco);
    }

    /**
     * Merece atenção de quem confere: exclusão, cancelamento, dinheiro a devolver, mudança de
     * acesso, exportação de dados pessoais.
     */
    public function sensivel(): self
    {
        return $this->com(['sensivel' => true]);
    }

    /**
     * Compara o registro antes e depois e guarda só os campos que mudaram.
     *
     * @param array<string,?string> $antes nome do campo => valor, como a pessoa lê
     * @param array<string,?string> $depois
     */
    public function mudando(array $antes, array $depois): self
    {
        $mudancas = [];
        foreach (array_keys($antes + $depois) as $campo) {
            $de = ($antes[$campo] ?? '') === '' ? null : $antes[$campo];
            $para = ($depois[$campo] ?? '') === '' ? null : $depois[$campo];
            if ($de !== $para) {
                $mudancas[] = ['campo' => $campo, 'antes' => $de, 'depois' => $para];
            }
        }

        return $this->com(['mudancas' => $mudancas]);
    }

    public function porque(?string $justificativa): self
    {
        return $this->com(['justificativa' => $justificativa]);
    }

    /**
     * @param array<string,mixed> $novos
     */
    private function com(array $novos): self
    {
        return new self(...array_merge(get_object_vars($this), $novos));
    }
}
