<?php

declare(strict_types=1);

namespace Clube\Modules\Portal\Presentation;

use Clube\Kernel\Http\NaoEncontrado;
use Clube\Kernel\Support\DadosPessoais;
use Clube\Kernel\Support\DestaquesDoPortal;
use Clube\Modules\Associados\Domain\Associado;
use Clube\Modules\Associados\Domain\AssociadoRepository;
use Clube\Modules\Associados\Domain\CategoriaRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Twig\Environment;

/**
 * Início e cadastro do associado. Escopo por dono: usa SEMPRE o associado vinculado ao
 * usuário logado — nunca um id vindo da URL. Jamais acessa a área interna.
 */
final class PortalController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly AssociadoRepository $associados,
        private readonly CategoriaRepository $categorias,
        private readonly DestaquesDoPortal $destaques,
        private readonly DadosPessoais $dadosPessoais,
        private readonly Psr17Factory $psr17,
    ) {
    }

    public function painel(ServerRequestInterface $request): string|ResponseInterface
    {
        $associado = $this->meuCadastro($request);
        if (!$associado instanceof Associado) {
            return $associado;
        }

        return $this->twig->render('@Portal/inicio.html.twig', [
            'primeiro_nome' => explode(' ', $associado->nome())[0],
            'destaques' => $this->destaques->para((int) $associado->id()),
        ]);
    }

    public function meusDados(ServerRequestInterface $request): string|ResponseInterface
    {
        $associado = $this->meuCadastro($request);
        if (!$associado instanceof Associado) {
            return $associado;
        }

        $categoria = $associado->categoriaId() !== null
            ? $this->categorias->porId($associado->categoriaId())
            : null;

        return $this->twig->render('@Portal/meus_dados.html.twig', [
            'a' => $associado,
            'categoria' => $categoria?->nome,
        ]);
    }

    /**
     * Direito de acesso/portabilidade (LGPD): o associado baixa os PRÓPRIOS
     * dados em formato aberto (JSON). Escopo por dono, como o painel.
     */
    public function exportar(ServerRequestInterface $request): ResponseInterface
    {
        $associado = $this->meuCadastro($request);
        if (!$associado instanceof Associado) {
            return $associado;
        }

        $categoria = $associado->categoriaId() !== null
            ? $this->categorias->porId($associado->categoriaId())
            : null;

        $dependentes = [];
        foreach ($associado->dependentes() as $d) {
            $dependentes[] = ['nome' => $d->nome, 'parentesco' => $d->parentesco];
        }

        $dados = [
            'exportado_em' => (new \DateTimeImmutable('now'))->format(DATE_ATOM),
            'nome' => $associado->nome(),
            'cpf' => $associado->cpf()->formatado(),
            'email' => $associado->email(),
            'telefone' => $associado->telefone(),
            'categoria' => $categoria?->nome,
            'situacao' => $associado->situacao()->rotulo(),
            'consentimento_lgpd_em' => $associado->consentimentoEm()?->format(DATE_ATOM),
            'dependentes' => $dependentes,
        ] + $this->dadosPessoais->de((int) $associado->id());

        return $this->downloadJson('meus-dados.json', $dados);
    }

    /**
     * @return Associado|ResponseInterface associado do usuário, ou o redirecionamento para entrar
     */
    private function meuCadastro(ServerRequestInterface $request): Associado|ResponseInterface
    {
        /** @var array<string,mixed>|null $user */
        $user = $request->getAttribute('user');
        $associadoId = is_array($user) ? ($user['associado_id'] ?? null) : null;

        if (!is_int($associadoId)) {
            return $this->psr17->createResponse(302)->withHeader('Location', '/entrar');
        }

        $associado = $this->associados->porId($associadoId);
        if ($associado === null) {
            throw new NaoEncontrado('Não encontramos o seu cadastro. Procure a secretaria do clube.');
        }

        return $associado;
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function downloadJson(string $arquivo, array $dados): ResponseInterface
    {
        $resposta = $this->psr17->createResponse(200)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $arquivo . '"');
        $resposta->getBody()->write(
            (string) json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        return $resposta;
    }
}
