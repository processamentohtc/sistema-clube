<?php

declare(strict_types=1);

namespace Clube\Kernel\Audit;

/**
 * Cada registro da trilha leva o resumo (SHA-256) do próprio conteúdo junto com o resumo do
 * anterior. Mudar, apagar ou inserir um registro direto no banco quebra todos os seguintes, e
 * a conferência mostra onde.
 *
 * Detecta adulteração; não a impede. Quem controla o servidor inteiro poderia refazer a
 * corrente: por isso vale guardar fora dele o último resumo conferido (ADR 0015).
 */
final class Corrente
{
    /** O "anterior" do primeiro registro. */
    public const string INICIO = '0000000000000000000000000000000000000000000000000000000000000000';

    /** Tudo o que o registro diz. A ordem faz parte do cálculo: nunca mude, só uma versão nova. */
    private const array COLUNAS = [
        'numero', 'ocorrido_em', 'tipo', 'origem', 'usuario', 'usuario_id', 'ip', 'user_agent', 'sistema_operacional',
        'navegador', 'dispositivo', 'modulo', 'operacao', 'sensivel', 'registro_tipo', 'registro_id', 'registro_nome',
        'registro_endereco', 'descricao', 'mudancas', 'justificativa', 'detalhes', 'busca',
    ];

    /**
     * @param array<string,mixed> $linha como foi gravada ou lida do banco
     */
    public static function resumo(string $anterior, array $linha): string
    {
        $partes = [$anterior];
        foreach (self::COLUNAS as $coluna) {
            $valor = $linha[$coluna] ?? null;
            // Cada banco devolve números e lógicos de um jeito; aqui viram o mesmo texto.
            $partes[] = match (true) {
                $coluna === 'sensivel' => (bool) $valor ? '1' : '0',
                $valor === null => null,
                default => (string) $valor,
            };
        }

        return hash('sha256', json_encode($partes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
