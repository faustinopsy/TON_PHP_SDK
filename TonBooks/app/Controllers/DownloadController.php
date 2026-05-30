<?php
declare(strict_types=1);

namespace TonBooks\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Session;
use TonBooks\Services\DownloadService;

/**
 * Serve PDFs protegidos via token de download.
 * GET /download/{token}
 */
final class DownloadController
{
    public function __construct(
        private readonly DownloadService $downloadService,
        private readonly Session         $session,
    ) {}

    public function serve(Request $request, Response $response, array $args): Response
    {
        $tokenStr = $args['token'] ?? '';
        $userId   = $this->session->get('user_id');

        if (!$userId) {
            $response->getBody()->write('<p>Faça login para baixar seus ebooks.</p>');
            return $response->withStatus(401);
        }

        try {
            $result = $this->downloadService->validateAndConsume($tokenStr, (int) $userId);

            $filePath = $result['filePath'];
            $fileName = $result['fileName'];

            // Stream do arquivo
            $fileSize = filesize($filePath);

            return $response
                ->withStatus(200)
                ->withHeader('Content-Type', 'application/pdf')
                ->withHeader('Content-Disposition', "attachment; filename=\"{$fileName}\"")
                ->withHeader('Content-Length', (string) ($fileSize ?: 0))
                ->withHeader('Cache-Control', 'private, no-cache')
                ->withBody(new \Slim\Psr7\Stream(fopen($filePath, 'r') ?: STDIN));

        } catch (\InvalidArgumentException $e) {
            $response->getBody()->write('<h1>Link inválido</h1><p>' . htmlspecialchars($e->getMessage()) . '</p>');
            return $response->withStatus(403);
        } catch (\RuntimeException $e) {
            $response->getBody()->write('<h1>Arquivo não encontrado</h1><p>' . htmlspecialchars($e->getMessage()) . '</p>');
            return $response->withStatus(404);
        }
    }
}
