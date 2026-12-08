<?php

declare(strict_types=1);

namespace Clube\Kernel\Auth;

/**
 * Confirma que quem está agindo é mesmo a pessoa indicada, para UMA ação (ADR 0012):
 * trocar a senha, liberar um pedido, inscrever-se. Não é login: não abre sessão.
 *
 * Quem pede a confirmação não sabe se ela foi por senha, PIN ou rosto. A resposta
 * vale só para a ação em andamento e não deve ser guardada para depois.
 */
interface ConfirmacaoDeIdentidade
{
    /**
     * Meio que será pedido a esta pessoa, para montar o formulário; nulo se ela não
     * tiver nenhum.
     */
    public function meioPara(int $usuarioId): ?MeioDeAutenticacao;

    /**
     * @param string $acao o que será feito, para a auditoria (ex.: "trocar a senha")
     * @param array<string,string> $prova o que o meio leu do formulário
     */
    public function confirmar(int $usuarioId, string $acao, array $prova): RespostaDaConfirmacao;
}
