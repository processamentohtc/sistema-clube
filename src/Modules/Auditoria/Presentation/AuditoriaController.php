<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria\Presentation;

use Clube\Modules\Auditoria\Infrastructure\ConsultaAuditoria;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Tela de consulta da auditoria (interna, somente leitura). Mostra a FRASE
 * legível por padrão, com os dados técnicos ao lado — para diretoria/secretaria
 * e, expandindo, para TI (doc 15, §3 e §6).
 */
final class AuditoriaController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly ConsultaAuditoria $consulta,
    ) {
    }

    public function index(ServerRequestInterface $request): string
    {
        /** @var array<string,mixed> $q */
        $q = $request->getQueryParams();
        $filtros = [
            'usuario' => trim((string) ($q['usuario'] ?? '')),
            'modulo' => trim((string) ($q['modulo'] ?? '')),
            'tipo' => trim((string) ($q['tipo'] ?? '')),
        ];

        return $this->twig->render('auditoria/lista.html.twig', [
            'registros' => $this->consulta->recentes($filtros),
            'modulos' => $this->consulta->modulos(),
            'filtros' => $filtros,
        ]);
    }
}
