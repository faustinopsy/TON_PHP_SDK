<?php
declare(strict_types=1);

namespace TonBooks\Core;

use DI\ContainerBuilder;
use Slim\App as SlimApp;
use Slim\Factory\AppFactory;

/**
 * Bootstrap da aplicação Slim 4.
 * Responsabilidade única: criar e configurar a instância Slim.
 */
final class App
{
    public static function create(string $rootDir): SlimApp
    {
        // 1. Construir container PHP-DI
        $builder = new ContainerBuilder();
        $builder->addDefinitions(Container::definitions($rootDir));

        // Compilação desativada: PHP-DI não suporta closures com `use` em modo compilado

        $container = $builder->build();

        // 2. Criar instância Slim com o container
        AppFactory::setContainer($container);
        $app = AppFactory::create();

        // 3. Middleware de parsing de body (necessário para POST/PUT)
        $app->addBodyParsingMiddleware();

        // 4. Middleware de routing
        $app->addRoutingMiddleware();

        // 5. Error handler
        $displayErrors = ($_ENV['APP_DEBUG'] ?? 'false') === 'true';
        $app->addErrorMiddleware($displayErrors, true, true);

        // 6. Registrar rotas
        Routes::register($app);

        return $app;
    }
}
