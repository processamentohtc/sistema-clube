<?php

declare(strict_types=1);

namespace Clube\Modules\Identidade\Presentation;

use Clube\Kernel\Auth\MeioDeAutenticacao;
use Clube\Kernel\Auth\MeiosDeAutenticacao;
use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\CaminhoInterno;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\EntradaInvalida;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Support\Navegacao;
use Clube\Modules\Identidade\Application\Acesso;
use Clube\Modules\Identidade\Application\EtapaDoAcesso;
use Clube\Modules\Identidade\Application\PassoDoAcesso;
use Clube\Modules\Identidade\Application\SituacaoDoAcesso;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Entrar e sair. Serve a qualquer meio de autenticação ligado na configuração: cada um
 * traz a própria tela e lê os próprios campos.
 */
final class AcessoController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly SessionAuth $sessao,
        private readonly MeiosDeAutenticacao $meios,
        private readonly Acesso $acesso,
        private readonly Navegacao $navegacao,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function mostrar(ServerRequestInterface $request): string|ResponseInterface
    {
        $para = $this->destino(Entrada::doEndereco($request));

        return $this->sessao->usuarioAtual() !== null
            ? $this->levarAo($para)
            : $this->tela($this->inicio(), null, $para);
    }

    public function entrar(ServerRequestInterface $request): string|ResponseInterface
    {
        $inicio = $this->inicio();
        $entrada = Entrada::doFormulario($request);
        $para = $this->destino($entrada);
        $lido = $this->lerTentativa($entrada, $inicio);

        return $lido === null
            ? $this->recusar($inicio, $para)
            : $this->responder($this->acesso->comecar(...$lido), $inicio, $para);
    }

    public function mostrarEtapa(ServerRequestInterface $request): string|ResponseInterface
    {
        $etapa = $this->acesso->etapa();

        return $etapa === null
            ? $this->redirecionar('/entrar')
            : $this->tela($etapa, null, $this->destino(Entrada::doEndereco($request)));
    }

    public function continuar(ServerRequestInterface $request): string|ResponseInterface
    {
        $etapa = $this->acesso->etapa();
        $entrada = Entrada::doFormulario($request);
        $para = $this->destino($entrada);
        if ($etapa === null) {
            return $this->tela($this->inicio(), 'O tempo para concluir a entrada acabou. Comece de novo, por favor.', $para);
        }
        $lido = $this->lerTentativa($entrada, $etapa);

        return $lido === null
            ? $this->recusar($etapa, $para)
            : $this->responder($this->acesso->continuar(...$lido), $etapa, $para);
    }

    public function sair(ServerRequestInterface $request): ResponseInterface
    {
        $this->sessao->sair();

        return $this->redirecionar('/entrar');
    }

    private function inicio(): EtapaDoAcesso
    {
        return new EtapaDoAcesso($this->meios->paraEntrar(), false);
    }

    /**
     * @return array{MeioDeAutenticacao, array<string,string>}|null nulo se algo não pôde ser lido
     */
    private function lerTentativa(Entrada $entrada, EtapaDoAcesso $etapa): ?array
    {
        $nomes = array_map('strval', array_keys($etapa->meios));

        try {
            $nome = $entrada->ler(static fn (Leitor $l): string => $l->opcao('meio', 'Forma de entrar', $nomes, $nomes[0] ?? ''));
            $meio = $etapa->meios[$nome] ?? null;

            return $meio === null ? null : [
                $meio,
                $entrada->ler(static fn (Leitor $l): array => $meio->ler($l, $etapa->identificado)),
            ];
        } catch (EntradaInvalida) {
            return null;
        }
    }

    /**
     * A tela que a pessoa queria abrir antes de precisar entrar. Só endereços deste sistema.
     */
    private function destino(Entrada $entrada): ?string
    {
        try {
            return $entrada->ler(static fn (Leitor $l): ?string => $l->textoOpcional(
                'para',
                'Destino',
                200,
                new Aceito(static fn (string $v): CaminhoInterno => new CaminhoInterno($v)),
            ));
        } catch (EntradaInvalida) {
            return null;
        }
    }

    private function responder(PassoDoAcesso $passo, EtapaDoAcesso $etapa, ?string $para): string|ResponseInterface
    {
        return match ($passo->situacao) {
            SituacaoDoAcesso::Entrou => $this->levarAo($para),
            SituacaoDoAcesso::Continua => $this->redirecionar('/entrar/continuar' . ($para === null ? '' : '?para=' . rawurlencode($para))),
            SituacaoDoAcesso::Recusado => $this->recusar($etapa, $para),
            SituacaoDoAcesso::Bloqueado => $this->bloqueado($passo->aguardarSegundos, $etapa, $para),
            SituacaoDoAcesso::Expirou => $this->tela(
                $this->inicio(),
                'O tempo para concluir a entrada acabou. Comece de novo, por favor.',
                $para,
            ),
            SituacaoDoAcesso::SemSegundoFator => $this->tela(
                $this->inicio(),
                'Sua função exige uma segunda confirmação, que ainda não foi cadastrada. Procure a administração do clube.',
                $para,
            ),
        };
    }

    /**
     * Mesma resposta para conta inexistente e prova errada: não revela quem tem conta.
     */
    private function recusar(EtapaDoAcesso $etapa, ?string $para): string
    {
        return $this->tela(
            $etapa,
            $etapa->identificado ? 'Não foi possível confirmar. Confira e tente novamente.' : 'Os dados de acesso não conferem. Confira e tente novamente.',
            $para,
        );
    }

    private function bloqueado(int $segundos, EtapaDoAcesso $etapa, ?string $para): ResponseInterface
    {
        $minutos = (int) ceil($segundos / 60);
        $resposta = $this->psr17->createResponse(429)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('Retry-After', (string) $segundos);
        $resposta->getBody()->write($this->tela($etapa, sprintf(
            'Foram muitas tentativas. Por segurança, aguarde %s e tente novamente. '
            . 'Se não consegue entrar, procure a secretaria.',
            $minutos === 1 ? '1 minuto' : $minutos . ' minutos',
        ), $para));

        return $resposta;
    }

    private function tela(EtapaDoAcesso $etapa, ?string $erro, ?string $para): string
    {
        return $this->twig->render('@Identidade/entrar.html.twig', [
            'etapa' => $etapa,
            'acao' => $etapa->emAndamento ? '/entrar/continuar' : '/entrar',
            'erro' => $erro,
            'para' => $para,
        ]);
    }

    /**
     * A tela pedida ou, sem ela, a primeira do menu da pessoa.
     */
    private function levarAo(?string $para): ResponseInterface
    {
        $usuario = $this->sessao->usuarioAtual();

        return $this->redirecionar($para ?? ($usuario === null ? '/entrar' : $this->navegacao->inicioDe($usuario)));
    }

    private function redirecionar(string $destino): ResponseInterface
    {
        return $this->psr17->createResponse(302)->withHeader('Location', $destino);
    }
}
