<?php

declare(strict_types=1);

namespace Clube\Modules\Auditoria\Presentation;

use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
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
        $modulos = $this->consulta->modulos();

        try {
            $filtros = Entrada::doEndereco($request)->ler(static fn (Leitor $l): array => [
                'usuario' => $l->textoOpcional('usuario', 'Usuário', 120) ?? '',
                'modulo' => $l->opcaoOpcional('modulo', 'Módulo', $modulos) ?? '',
                'tipo' => $l->opcaoOpcional('tipo', 'Tipo', ['acesso', 'dominio']) ?? '',
            ]);
        } catch (EntradaInvalida) {
            $filtros = ['usuario' => '', 'modulo' => '', 'tipo' => ''];
        }

        return $this->twig->render('@Auditoria/lista.html.twig', [
            'registros' => $this->consulta->recentes($filtros),
            'modulos' => $modulos,
            'filtros' => $filtros,
        ]);
    }
}
