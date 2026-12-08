<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Application;

use Clube\Kernel\Audit\AuditContext;
use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\MeiosDeAutenticacao;
use Clube\Kernel\Auth\ResultadoDaVerificacao;
use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Auth\TentativaDeAcesso;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Events\EventDispatcher;
use Clube\Modules\Identidade\Domain\Contas;
use Clube\Modules\Identidade\Domain\LoginRealizado;
use Clube\Modules\Identidade\Domain\LoginRecusado;
use Psr\Clock\ClockInterface;

/**
 * Caso de uso: entrar no sistema, por qualquer meio e em quantas etapas forem
 * necessárias (ADR 0008). Aqui ficam as regras que valem para todos os meios: limite
 * de tentativas, conta ativa, segundo fator por papel, auditoria e abertura da sessão.
 */
final class Acesso
{
    private const int VALIDADE_DA_ETAPA = 300;

    public function __construct(
        private readonly MeiosDeAutenticacao $meios,
        private readonly Contas $contas,
        private readonly SessionAuth $sessao,
        private readonly FreioDeTentativas $freio,
        private readonly AuditContext $contexto,
        private readonly EventDispatcher $events,
        private readonly Config $config,
        private readonly ClockInterface $relogio,
    ) {
    }

    /**
     * Primeira etapa: ainda não se sabe quem é.
     *
     * @param array<string,string> $dados
     */
    public function comecar(MeioDeAutenticacao $meio, array $dados): PassoDoAcesso
    {
        $this->sessao->esquecerPendente();

        return $this->tentar($meio, new TentativaDeAcesso($dados), [], []);
    }

    /**
     * A etapa pendente desta sessão, se houver e ainda valer.
     */
    public function etapa(): ?EtapaDoAcesso
    {
        $pendente = $this->pendente();
        if ($pendente === null) {
            return null;
        }

        return new EtapaDoAcesso(
            $this->opcoes($pendente),
            $pendente['usuario_id'] !== null,
            $pendente['para_tela'],
            emAndamento: true,
        );
    }

    /**
     * Etapas seguintes. Só aceita um dos meios oferecidos em {@see etapa}.
     *
     * @param array<string,string> $dados
     */
    public function continuar(MeioDeAutenticacao $meio, array $dados): PassoDoAcesso
    {
        $pendente = $this->pendente();
        if ($pendente === null || !isset($this->opcoes($pendente)[$meio->nome()])) {
            $this->sessao->esquecerPendente();

            return PassoDoAcesso::de(SituacaoDoAcesso::Expirou);
        }

        return $this->tentar(
            $meio,
            new TentativaDeAcesso($dados, $pendente['usuario_id'], $pendente['estado']),
            $pendente['fatores'],
            $pendente['marcas'],
        );
    }

    /**
     * @param list<string> $fatores nomes dos meios que a pessoa já venceu nesta entrada
     * @param list<string> $marcas tentativas já contadas nas etapas anteriores deste meio
     */
    private function tentar(MeioDeAutenticacao $meio, TentativaDeAcesso $tentativa, array $fatores, array $marcas): PassoDoAcesso
    {
        $identificada = $tentativa->usuarioId !== null;
        $conta = $identificada ? 'usuario:' . $tentativa->usuarioId : $meio->conta($tentativa->dados);
        $marca = bin2hex(random_bytes(16));

        $espera = $this->freio->contar($conta, $identificada, $marca);
        if ($espera > 0) {
            return PassoDoAcesso::bloqueado($espera);
        }

        $resultado = $meio->verificar($tentativa);
        if ($resultado->continua) {
            return $this->pedirMaisUmaEtapa($meio, $tentativa, $resultado, $fatores, [...$marcas, $marca]);
        }

        $usuarioId = $resultado->usuarioId;
        $nome = $usuarioId !== null ? $this->contas->nome($usuarioId) : null;
        $outraPessoa = $identificada && $usuarioId !== $tentativa->usuarioId;
        if (!$resultado->identificada || $usuarioId === null || $nome === null || $outraPessoa) {
            $this->events->dispatch(new LoginRecusado($nome === null ? null : $usuarioId, $nome, $meio->rotulo()));

            return PassoDoAcesso::de(SituacaoDoAcesso::Recusado);
        }

        $this->freio->acertou($conta, $identificada, $marca, ...$marcas);

        return $this->concluir($usuarioId, $nome, [...$fatores, $meio->nome()]);
    }

    /**
     * @param non-empty-list<string> $fatores
     */
    private function concluir(int $usuarioId, string $nome, array $fatores): PassoDoAcesso
    {
        if (count($fatores) < 2 && $this->exigeSegundoFator($usuarioId)) {
            if ($this->meios->daPessoa($usuarioId, $fatores) === []) {
                $this->sessao->esquecerPendente();

                return PassoDoAcesso::de(SituacaoDoAcesso::SemSegundoFator);
            }
            $this->guardar(null, $usuarioId, $fatores);

            return PassoDoAcesso::de(SituacaoDoAcesso::Continua);
        }

        $this->sessao->abrir($usuarioId);
        $this->contexto->identificar($nome, $usuarioId);
        $meios = $this->meios->todos();
        $this->events->dispatch(new LoginRealizado(
            $usuarioId,
            $nome,
            array_map(static fn (string $f): string => $meios[$f]->rotulo(), $fatores),
        ));

        return PassoDoAcesso::de(SituacaoDoAcesso::Entrou);
    }

    /**
     * @param list<string> $fatores
     * @param list<string> $marcas
     */
    private function pedirMaisUmaEtapa(
        MeioDeAutenticacao $meio,
        TentativaDeAcesso $tentativa,
        ResultadoDaVerificacao $resultado,
        array $fatores,
        array $marcas,
    ): PassoDoAcesso {
        $this->guardar(
            $meio->nome(),
            $tentativa->usuarioId,
            $fatores,
            $resultado->estado,
            $resultado->paraTela,
            $marcas,
        );

        return PassoDoAcesso::de(SituacaoDoAcesso::Continua);
    }

    private function exigeSegundoFator(int $usuarioId): bool
    {
        $papeis = (array) $this->config->get('autenticacao.segundo_fator.papeis', []);

        return array_intersect($papeis, $this->contas->papeis($usuarioId)) !== [];
    }

    /**
     * @param string|null $meio o que pediu a etapa; nulo quando falta o segundo fator
     * @param list<string> $fatores
     * @param array<string,string> $estado
     * @param array<string,string> $paraTela
     * @param list<string> $marcas
     */
    private function guardar(
        ?string $meio,
        ?int $usuarioId,
        array $fatores,
        array $estado = [],
        array $paraTela = [],
        array $marcas = [],
    ): void {
        $this->sessao->guardarPendente([
            'expira_em' => $this->relogio->now()->getTimestamp() + self::VALIDADE_DA_ETAPA,
            'meio' => $meio,
            'usuario_id' => $usuarioId,
            'fatores' => $fatores,
            'estado' => $estado,
            'para_tela' => $paraTela,
            'marcas' => $marcas,
        ]);
    }

    /**
     * @return array{expira_em:int, meio:?string, usuario_id:?int, fatores:list<string>, estado:array<string,string>, para_tela:array<string,string>, marcas:list<string>}|null
     */
    private function pendente(): ?array
    {
        /** @var array{expira_em:int, meio:?string, usuario_id:?int, fatores:list<string>, estado:array<string,string>, para_tela:array<string,string>, marcas:list<string>}|null $pendente */
        $pendente = $this->sessao->pendente();

        return $pendente !== null && $pendente['expira_em'] > $this->relogio->now()->getTimestamp() ? $pendente : null;
    }

    /**
     * @param array{meio:?string, usuario_id:?int, fatores:list<string>, ...} $pendente
     * @return array<string,MeioDeAutenticacao>
     */
    private function opcoes(array $pendente): array
    {
        if ($pendente['meio'] !== null) {
            return array_intersect_key($this->meios->todos(), [$pendente['meio'] => true]);
        }

        return $pendente['usuario_id'] !== null
            ? $this->meios->daPessoa($pendente['usuario_id'], $pendente['fatores'])
            : [];
    }
}
