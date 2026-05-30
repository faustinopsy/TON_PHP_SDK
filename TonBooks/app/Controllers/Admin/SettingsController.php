<?php
declare(strict_types=1);

namespace TonBooks\Controllers\Admin;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;

final class SettingsController
{
    public function __construct(private readonly Renderer $renderer) {}

    public function index(Request $request, Response $response): Response
    {
        return $this->renderer->render($response, 'admin/settings.php', [
            'title' => 'Configurações — TonBooks Admin',
            'page'  => 'admin',
        ], 'admin/layout.php');
    }
}
