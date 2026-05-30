<?php
declare(strict_types=1);

namespace TonBooks\Core;

use PDO;
use Psr\Container\ContainerInterface;
use TonBooks\Controllers\Admin\AdminAuthController;
use TonBooks\Controllers\Admin\DashboardController;
use TonBooks\Controllers\Admin\OrdersController as AdminOrdersController;
use TonBooks\Controllers\Admin\ProductController;
use TonBooks\Controllers\Admin\SettingsController;
use TonBooks\Controllers\CartController;
use TonBooks\Controllers\DownloadController;
use TonBooks\Controllers\LibraryController;
use TonBooks\Controllers\OrderController;
use TonBooks\Controllers\PaymentController;
use TonBooks\Controllers\StoreController;
use TonBooks\Controllers\UserController;
use TonBooks\Middleware\AdminMiddleware;
use TonBooks\Middleware\AuthMiddleware;
use TonBooks\Services\CartService;
use TonBooks\Services\CheckoutService;
use TonBooks\Services\DeliveryService;
use TonBooks\Services\DownloadService;
use TonBooks\Services\PaymentService;
use TonBooks\Services\TonService;

/**
 * Definições do container PHP-DI.
 * Cada classe recebe suas dependências injetadas automaticamente.
 */
final class Container
{
    public static function definitions(string $rootDir): array
    {
        return [

            // ── Raiz do projeto ────────────────────────────────────────────
            'rootDir' => $rootDir,

            // ── Database ───────────────────────────────────────────────────
            PDO::class => function () use ($rootDir): PDO {
                return Database::getInstance($rootDir);
            },

            // ── Session ────────────────────────────────────────────────────
            Session::class => function (): Session {
                return new Session();
            },

            // ── Renderer ───────────────────────────────────────────────────
            Renderer::class => function () use ($rootDir): Renderer {
                return new Renderer($rootDir . '/app/Views');
            },

            // ── TonService ─────────────────────────────────────────────────
            TonService::class => function (): TonService {
                return new TonService();
            },

            // ── Services ───────────────────────────────────────────────────
            CartService::class => function (ContainerInterface $c): CartService {
                return new CartService($c->get(Session::class), $c->get(PDO::class));
            },

            CheckoutService::class => function (ContainerInterface $c): CheckoutService {
                return new CheckoutService($c->get(PDO::class), $c->get(TonService::class));
            },

            PaymentService::class => function (ContainerInterface $c): PaymentService {
                return new PaymentService($c->get(TonService::class), $c->get(PDO::class));
            },

            DeliveryService::class => function (ContainerInterface $c) use ($rootDir): DeliveryService {
                return new DeliveryService(
                    $c->get(PDO::class),
                    new Mailer(),
                    $rootDir
                );
            },

            DownloadService::class => function (ContainerInterface $c) use ($rootDir): DownloadService {
                return new DownloadService($c->get(PDO::class), $rootDir);
            },

            // ── Middleware ─────────────────────────────────────────────────
            AuthMiddleware::class => function (ContainerInterface $c): AuthMiddleware {
                return new AuthMiddleware($c->get(Session::class));
            },

            AdminMiddleware::class => function (ContainerInterface $c): AdminMiddleware {
                return new AdminMiddleware($c->get(PDO::class));
            },

            // ── Controllers ────────────────────────────────────────────────
            StoreController::class => function (ContainerInterface $c): StoreController {
                return new StoreController($c->get(PDO::class), $c->get(Session::class), $c->get(Renderer::class));
            },

            CartController::class => function (ContainerInterface $c): CartController {
                return new CartController($c->get(CartService::class), $c->get(Renderer::class));
            },

            UserController::class => function (ContainerInterface $c): UserController {
                return new UserController($c->get(PDO::class), $c->get(Session::class), $c->get(TonService::class));
            },

            OrderController::class => function (ContainerInterface $c): OrderController {
                return new OrderController($c->get(CheckoutService::class), $c->get(Session::class));
            },

            PaymentController::class => function (ContainerInterface $c): PaymentController {
                return new PaymentController(
                    $c->get(PDO::class),
                    $c->get(PaymentService::class),
                    $c->get(DeliveryService::class),
                    $c->get(Renderer::class),
                    $c->get(Session::class)
                );
            },

            LibraryController::class => function (ContainerInterface $c): LibraryController {
                return new LibraryController($c->get(PDO::class), $c->get(Session::class), $c->get(Renderer::class));
            },

            DownloadController::class => function (ContainerInterface $c): DownloadController {
                return new DownloadController($c->get(DownloadService::class), $c->get(Session::class));
            },

            // Admin Controllers
            AdminAuthController::class => function (ContainerInterface $c): AdminAuthController {
                return new AdminAuthController($c->get(PDO::class));
            },

            DashboardController::class => function (ContainerInterface $c): DashboardController {
                return new DashboardController($c->get(PDO::class), $c->get(TonService::class), $c->get(Renderer::class));
            },

            AdminOrdersController::class => function (ContainerInterface $c): AdminOrdersController {
                return new AdminOrdersController($c->get(PDO::class), $c->get(DeliveryService::class), $c->get(Renderer::class));
            },

            SettingsController::class => function (ContainerInterface $c): SettingsController {
                return new SettingsController($c->get(Renderer::class));
            },

            ProductController::class => function (ContainerInterface $c) use ($rootDir): ProductController {
                return new ProductController($c->get(Renderer::class), $rootDir);
            },
        ];
    }
}
