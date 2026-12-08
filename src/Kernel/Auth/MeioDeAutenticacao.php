<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

use Clube\Kernel\Entrada\Leitor;

/**
 * Uma forma de a pessoa provar quem é: senha, chave de acesso, código... (ADR 0008).
 *
 * O meio só responde "é esta pessoa?". Limite de tentativas, auditoria, segundo
 * fator e sessão ficam fora dele e valem para todos, sem ninguém precisar lembrar.
 * Para acrescentar um meio: implemente este contrato, inclua a classe em
 * config/autenticacao.php e faça-a passar em ContratoDoMeioTestCase.
 */
interface MeioDeAutenticacao
{
    /**
     * Nome curto e fixo, gravado na credencial (ex.: "senha").
     */
    public function nome(): string;

    /**
     * Nome para as pessoas (ex.: "E-mail e senha").
     */
    public function rotulo(): string;

    /**
     * Serve para começar a entrada, descobrindo sozinho de quem é a conta? Se não,
     * só é usado depois que a pessoa já foi identificada (segundo fator, confirmação).
     */
    public function identificaSozinho(): bool;

    /**
     * Esta pessoa tem uma credencial válida deste meio?
     */
    public function disponivelPara(int $usuarioId): bool;

    /**
     * Modelo Twig com os campos do formulário. Recebe `identificado` e os dados que
     * o próprio meio mandou para a tela ao pedir mais uma etapa.
     */
    public function tela(): string;

    /**
     * Lê os campos do formulário.
     *
     * @param bool $identificado a pessoa já é conhecida (não pergunte o e-mail de novo)
     * @return array<string,string>
     */
    public function ler(Leitor $leitor, bool $identificado): array;

    /**
     * Conta que se tenta acessar, para o limite de tentativas. Vazio se o meio não
     * pergunta; nesse caso vale só o limite por rede.
     *
     * @param array<string,string> $dados
     */
    public function conta(array $dados): string;

    /**
     * Confere a prova. Deve demorar o mesmo tempo exista a conta ou não.
     */
    public function verificar(TentativaDeAcesso $tentativa): ResultadoDaVerificacao;
}
