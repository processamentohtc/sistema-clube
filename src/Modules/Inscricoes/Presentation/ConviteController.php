<?php

declare(strict_types=1);

namespace Clube\Modules\Inscricoes\Presentation;

use Clube\Kernel\Auth\LimiteDeTentativas;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Entrada\Aceito;
use Clube\Kernel\Entrada\Entrada;
use Clube\Kernel\Entrada\Leitor;
use Clube\Kernel\Http\IpDoCliente;
use Clube\Modules\Eventos\Domain\Evento;
use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Application\InscreverConvidado;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\InscricoesBarradas;
use Clube\Shared\Email;
use Clube\Shared\NomeDePessoa;
use Clube\Shared\Telefone;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Página PÚBLICA por token: inscrição de convidado (sem conta). O link carrega
 * um token que identifica um único evento; cada acesso é auditado. Coleta dados
 * pessoais com consentimento LGPD (doc 10 §1.2/§4).
 */
final class ConviteController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly EventoRepository $eventos,
        private readonly InscricaoRepository $inscricoes,
        private readonly InscreverConvidado $inscrever,
        private readonly LimiteDeTentativas $limite,
        private readonly InscricoesBarradas $barradas,
        private readonly IpDoCliente $ip,
        private readonly Config $config,
        private readonly Psr17Factory $psr17,
    ) {
    }

    /**
     * @param array<string,string> $vars
     */
    public function abrir(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $evento = $this->eventos->porToken((string) $vars['token']);
        if (!$evento instanceof Evento) {
            return $this->indisponivel('Este link de convite é inválido ou foi desativado.');
        }

        return $this->formulario($evento, $vars['token'], []);
    }

    /**
     * @param array<string,string> $vars
     */
    public function inscrever(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $token = (string) $vars['token'];
        $evento = $this->eventos->porToken($token);
        if (!$evento instanceof Evento) {
            return $this->indisponivel('Este link de convite é inválido ou foi desativado.');
        }

        $eventoId = $evento->id();
        if ($eventoId === null) {
            return $this->indisponivel('Este evento não está disponível.');
        }

        $entrada = Entrada::doFormulario($request);

        try {
            [$convidado, $consentimento] = $entrada->ler(static fn (Leitor $l): array => [
                [
                    $l->texto('nome', 'Nome completo', NomeDePessoa::TAMANHO_MAXIMO, new Aceito(
                        static fn (string $v): NomeDePessoa => new NomeDePessoa($v)
                    )),
                    $l->textoOpcional('email', 'E-mail', 254, new Aceito(static fn (string $v): Email => new Email($v))),
                    $l->textoOpcional('telefone', 'Telefone', 30, new Aceito(
                        static fn (string $v): Telefone => new Telefone($v)
                    )),
                ],
                $l->marcado('consentimento'),
            ]);

            $espera = $this->limite->tentar(
                'convite:' . $this->ip->de($request),
                bin2hex(random_bytes(16)),
                (int) $this->config->get('seguranca.inscricoes_publicas.limite', 30),
                (int) $this->config->get('seguranca.inscricoes_publicas.janela_segundos', 3600),
            );
            if ($espera > 0) {
                $this->barradas->registrar($eventoId); // a equipe é avisada nas telas internas

                return $this->muitosEnvios($evento, $token, $entrada->valores(), $espera);
            }

            $id = $this->inscrever->executar($eventoId, DadosConvidado::informado(...$convidado), $consentimento);
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->formulario($evento, $token, $entrada->valores(), $e->getMessage(), $entrada->erros());
        }

        // Endereço próprio do comprovante: pode ser guardado, e recarregar a
        // página não repete a inscrição.
        return $this->psr17->createResponse(303)
            ->withHeader('Location', '/inscricao/' . $this->inscricoes->porId($id)?->codigo());
    }

    /**
     * Comprovante do convidado, pelo código da própria inscrição.
     *
     * @param array<string,string> $vars
     */
    public function comprovante(ServerRequestInterface $request, array $vars): string|ResponseInterface
    {
        $inscricao = $this->inscricoes->porCodigo($vars['codigo']);
        if ($inscricao === null) {
            return $this->indisponivel('Não encontramos esta inscrição.');
        }

        return $this->twig->render('@Inscricoes/convite/comprovante.html.twig', [
            'inscricao' => $inscricao,
            'evento' => $this->eventos->porId($inscricao->eventoId()),
        ]);
    }

    /**
     * @param array<string,mixed> $valores
     */
    private function muitosEnvios(Evento $evento, string $token, array $valores, int $segundos): ResponseInterface
    {
        $resposta = $this->psr17->createResponse(429)
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('Retry-After', (string) $segundos);
        $resposta->getBody()->write($this->formulario(
            $evento,
            $token,
            $valores,
            'Recebemos muitas inscrições desta mesma rede em pouco tempo. Se estiver no Wi-Fi, tente pela internet do '
            . 'celular. Se preferir, aguarde alguns minutos ou procure a secretaria.',
        ));

        return $resposta;
    }

    /**
     * @param array<string,mixed> $valores
     * @param array<string,string> $erros
     */
    private function formulario(
        Evento $evento,
        string $token,
        array $valores,
        ?string $erro = null,
        array $erros = [],
    ): string {
        return $this->twig->render('@Inscricoes/convite/formulario.html.twig', [
            'evento' => $evento,
            'token' => $token,
            'aberto' => $evento->inscricoesAbertas(new \DateTimeImmutable('now')),
            'erro' => $erro,
            'erros' => $erros,
            'valores' => $valores,
        ]);
    }

    private function indisponivel(string $motivo): ResponseInterface
    {
        $html = $this->twig->render('@Inscricoes/convite/indisponivel.html.twig', ['motivo' => $motivo]);
        $resposta = $this->psr17->createResponse(404)
            ->withHeader('Content-Type', 'text/html; charset=utf-8');
        $resposta->getBody()->write($html);

        return $resposta;
    }
}
