<?php
declare(strict_types=1);

/**
 * TonBooks — Front Controller
 * Ponto de entrada único: carrega o autoloader, inicializa o .env e despacha via Slim.
 */

// Resolver a raiz do projeto (um nível acima de /public)
$rootDir = dirname(__DIR__);

// 1. Autoloader Composer
require $rootDir . '/vendor/autoload.php';

// 2. Carregar variáveis de ambiente
$dotenv = Dotenv\Dotenv::createImmutable($rootDir);
$dotenv->safeLoad();

// 3. Criar e executar a aplicação Slim
$app = TonBooks\Core\App::create($rootDir);
$app->run();
