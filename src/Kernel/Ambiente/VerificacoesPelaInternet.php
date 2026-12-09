<?php

declare(strict_types=1);

namespace Clube\Kernel\Ambiente;

use Clube\Kernel\Support\EnderecoOficial;

/**
 * Abre o próprio sistema pelo endereço oficial, como um visitante, e confere o que só o servidor
 * web pode errar: HTTPS e arquivos que não deveriam estar à vista.
 */
final class VerificacoesPelaInternet
{
    private const array PRIVADOS = ['/.env', '/.git/HEAD', '/composer.json', '/config/app.php', '/storage/database.sqlite', '/storage/logs/app.log', '/../.env'];

    public function __construct(private readonly EnderecoOficial $endereco)
    {
    }

    /**
     * @return list<Verificacao>
     */
    public function todas(): array
    {
        if (!$this->endereco->comHttps()) {
            return [Verificacao::erro('Sem APP_URL com https, não há o que abrir.')];
        }

        [$status, $cabecalhos] = $this->abrir($this->endereco->completo('/entrar'));
        if ($status !== 200) {
            return [Verificacao::erro(sprintf('A tela de entrar não abriu pelo endereço oficial (%s). Confira o DNS, o certificado e o servidor web.', $status === 0 ? 'sem resposta' : 'status ' . $status))];
        }

        $expostos = array_filter(self::PRIVADOS, fn (string $caminho): bool => $this->abrir($this->endereco->completo($caminho))[0] === 200);
        [$semHttps, $destino] = $this->abrir('http://' . $this->endereco->host() . '/entrar');

        return [
            Verificacao::certo('O sistema abre pelo endereço oficial, com certificado válido.'),
            isset($cabecalhos['strict-transport-security'])
                ? Verificacao::certo('O navegador é instruído a só usar HTTPS.')
                : Verificacao::erro('A resposta veio sem a instrução de só usar HTTPS. O sistema está com APP_ENV=production?'),
            $expostos === []
                ? Verificacao::certo('Os arquivos privados não estão à vista.')
                : Verificacao::erro('ARQUIVOS PRIVADOS À VISTA: ' . implode(', ', $expostos) . '. A raiz do servidor web precisa ser a pasta public/. Troque as senhas do .env.'),
            $semHttps === 0 || ($semHttps >= 300 && $semHttps < 400 && str_starts_with($destino['location'] ?? '', 'https://'))
                ? Verificacao::certo('Quem chega sem HTTPS é levado ao endereço seguro.')
                : Verificacao::erro('Sem HTTPS, o sistema responde em vez de levar ao endereço seguro.'),
        ];
    }

    /**
     * @return array{int, array<string,string>} status (0 sem resposta) e cabeçalhos
     */
    private function abrir(string $url): array
    {
        $contexto = stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10]]);
        $resposta = @fopen($url, 'rb', false, $contexto);
        if ($resposta === false) {
            return [0, []];
        }
        $linhas = (array) (stream_get_meta_data($resposta)['wrapper_data'] ?? []);
        fclose($resposta);

        $cabecalhos = [];
        foreach ($linhas as $linha) {
            [$nome, $valor] = array_pad(explode(':', (string) $linha, 2), 2, '');
            $cabecalhos[strtolower(trim($nome))] = trim($valor);
        }

        return [preg_match('#^HTTP/\S+ (\d{3})#', (string) ($linhas[0] ?? ''), $m) === 1 ? (int) $m[1] : 0, $cabecalhos];
    }
}
