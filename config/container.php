<?php

declare(strict_types=1);

use Clube\Kernel\Audit\AuditLogger;
use Clube\Kernel\Auth\LimiteDeTentativas;
use Clube\Kernel\Auth\Recados;
use Clube\Kernel\Auth\SessionAuth;
use Clube\Kernel\Auth\SqlLimiteDeTentativas;
use Clube\Kernel\Config\Config;
use Clube\Kernel\Correio\Correio;
use Clube\Kernel\Correio\FabricaDoCorreio;
use Clube\Kernel\Http\RouteCollector;
use Clube\Kernel\Http\Router;
use Clube\Kernel\Module\Catalogo;
use Clube\Kernel\Support\AvisosInternos;
use Clube\Kernel\Support\DataPorExtenso;
use Clube\Kernel\Support\Navegacao;
use Clube\Kernel\Support\Recursos;
use Clube\Kernel\Support\Relogio;
use Clube\Kernel\Support\ServicosDeTela;

use function DI\autowire;

use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Definições de infraestrutura para o container (PSR-11).
 * O núcleo (ContainerFactory) já registra os serviços do kernel; aqui ficam
 * as escolhas de bibliotecas (log, templates). Trocar uma peça é trocar aqui.
 * O que é de um módulo fica nele: veja Modulo::ligacoes().
 */
return [
    // Log da aplicação (PSR-3 via Monolog).
    LoggerInterface::class => function (Config $config): LoggerInterface {
        $logger = new Logger('app');
        // Um arquivo por dia; os de mais de 30 dias são apagados.
        $logger->pushHandler(new RotatingFileHandler(
            $config->basePath . '/storage/logs/app.log',
            30,
            $config->get('app.env') === 'production' ? Level::Info : Level::Debug,
        ));

        return $logger;
    },

    // Espelho da auditoria em ARQUIVO (rede de segurança / conveniência de dev).
    // A trilha oficial vai para o BANCO SEPARADO via AuditStore (doc 15); este
    // arquivo preserva o evento caso a escrita no banco falhe (reprocessável).
    AuditLogger::class => function (Config $config): AuditLogger {
        $logger = new Logger('auditoria');
        $logger->pushHandler(new StreamHandler(
            $config->basePath . '/storage/logs/audit.log',
            Level::Info
        ));

        return new AuditLogger($logger);
    },

    // E-mail, conforme config/correio.php.
    Correio::class => static fn (FabricaDoCorreio $fabrica): Correio => $fabrica->criar(),

    // Templates (Twig).
    Environment::class => function (
        Config $config,
        AvisosInternos $avisos,
        Navegacao $navegacao,
        Recursos $recursos,
        DataPorExtenso $datas,
        RouteCollector $rotas,
        Catalogo $catalogo,
        ServicosDeTela $servicos,
        Recados $recados,
        SessionAuth $sessao,
    ): Environment {
        $loader = new FilesystemLoader($config->basePath . '/resources/views');
        foreach ($catalogo->telas() as $modulo => $pasta) {
            $loader->addPath($pasta, $modulo); // "@Setores/lista.html.twig"
        }
        $twig = new Environment($loader, [
            'debug' => (bool) $config->get('app.debug', false),
            'cache' => false,
            'strict_variables' => true,
        ]);
        $twig->addGlobal('app_nome', $config->get('app.name'));
        // Recados dos módulos para a equipe, mostrados no topo das telas internas.
        $twig->addGlobal('avisos_internos', $avisos);
        $twig->addGlobal('navegacao', $navegacao);
        // "Associado cadastrado.": o que a pessoa acabou de fazer deu certo.
        $twig->addGlobal('recados', $recados);
        // Para a tela avisar antes de a sessão terminar; zero se ninguém entrou.
        $twig->addFunction(new TwigFunction('sessao_minutos', static fn (): int => $navegacao->alguemEntrou() ? $sessao->minutos() : 0));
        // recurso('clube.css'): endereço de um arquivo de public/assets.
        $twig->addFunction(new TwigFunction('recurso', $recursos->endereco(...)));
        // tela_existe('/eventos'): só oferece o link se o módulo dono da tela estiver ligado.
        $twig->addFunction(new TwigFunction(
            'tela_existe',
            static fn (string $caminho): bool => (new Router($rotas))->match('GET', $caminho)[0] === Router::FOUND,
        ));
        // pode('setores.editar'): a pessoa que está na tela tem esta permissão?
        $twig->addFunction(new TwigFunction('pode', $navegacao->pode(...)));
        // servico('pagamentos'): o que outro módulo oferece às telas, ou nulo se desligado.
        $twig->addFunction(new TwigFunction('servico', $servicos->pedir(...)));
        $twig->addFilter(new TwigFilter('quando', $datas->quando(...)));
        $twig->addFilter(new TwigFilter('dia', $datas->dia(...)));

        return $twig;
    },

    LimiteDeTentativas::class => autowire(SqlLimiteDeTentativas::class),
    ClockInterface::class => autowire(Relogio::class),
];
