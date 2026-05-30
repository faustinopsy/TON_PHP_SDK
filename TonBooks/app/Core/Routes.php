<?php
declare(strict_types=1);

namespace TonBooks\Core;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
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
use TonBooks\Middleware\SecurityHeadersMiddleware;

/**
 * Registro centralizado de todas as rotas da aplicação.
 */
final class Routes
{
    public static function register(App $app): void
    {
        // ── Middleware global ──────────────────────────────────────────────
        $app->add(SecurityHeadersMiddleware::class);

        // ── Páginas HTML (server-side rendered) ───────────────────────────
        $app->get('/', [StoreController::class, 'index']);
        $app->get('/carrinho', [CartController::class, 'show']);
        $app->get('/pagar/{id:[0-9]+}', [PaymentController::class, 'show']);
        $app->get('/biblioteca', [LibraryController::class, 'show']);
        $app->get('/download/{token}', [DownloadController::class, 'serve']);

        // ── API JSON ───────────────────────────────────────────────────────
        $app->post('/api/identify',   [UserController::class, 'identify']);
        $app->delete('/api/identify', [UserController::class, 'logout']);

        // Carrinho (requer sessão de usuário)
        $app->post('/api/cart/add', [CartController::class, 'add'])
            ->add(AuthMiddleware::class);
        $app->delete('/api/cart/{book_id}', [CartController::class, 'remove'])
            ->add(AuthMiddleware::class);
        $app->get('/api/cart', [CartController::class, 'getJson'])
            ->add(AuthMiddleware::class);

        // Checkout
        $app->post('/api/checkout', [OrderController::class, 'checkout'])
            ->add(AuthMiddleware::class);

        // Status de pagamento (polling)
        $app->get('/api/order/{id:[0-9]+}/status', [PaymentController::class, 'status']);

        // Biblioteca
        $app->post('/api/library/regenerate', [LibraryController::class, 'regenerateToken'])
            ->add(AuthMiddleware::class);

        // ── Admin (login/logout fora do grupo protegido) ───────────────────
        $app->post('/admin/login', [AdminAuthController::class, 'login']);
        $app->post('/admin/logout', [AdminAuthController::class, 'logout']);
        $app->get('/admin/login', [AdminAuthController::class, 'loginPage']);

        // Grupo protegido pelo AdminMiddleware
        $app->group('/admin', function (RouteCollectorProxy $group): void {
            $group->get('', [DashboardController::class, 'index']);

            // Pedidos
            $group->get('/orders', [AdminOrdersController::class, 'list']);
            $group->post('/orders/{id:[0-9]+}/resend', [AdminOrdersController::class, 'resend']);

            // Produtos (catálogo)
            $group->get('/products',                     [ProductController::class, 'index']);
            $group->get('/products/new',                 [ProductController::class, 'create']);
            $group->post('/products',                    [ProductController::class, 'store']);
            $group->get('/products/{id}/edit',           [ProductController::class, 'edit']);
            $group->post('/products/{id}',               [ProductController::class, 'update']);
            $group->post('/products/{id}/delete',        [ProductController::class, 'destroy']);

            // Configurações
            $group->get('/settings', [SettingsController::class, 'index']);
        })->add(AdminMiddleware::class);
    }
}
