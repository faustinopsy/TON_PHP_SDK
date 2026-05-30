<?php
declare(strict_types=1);

namespace TonBooks\Controllers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;
use TonBooks\Core\Session;
use TonBooks\Models\Book;
use TonBooks\Models\DownloadToken;
use TonBooks\Models\UserLibrary;

/**
 * Biblioteca pessoal do usuário.
 */
final class LibraryController
{
    public function __construct(
        private readonly PDO      $pdo,
        private readonly Session  $session,
        private readonly Renderer $renderer,
    ) {}

    /** GET /biblioteca */
    public function show(Request $request, Response $response): Response
    {
        $userId  = $this->session->get('user_id');
        $rootDir = dirname(__DIR__, 2);

        $entries = [];
        if ($userId) {
            $library = UserLibrary::findByUser($this->pdo, (int) $userId);
            foreach ($library as $entry) {
                $book  = Book::findById($rootDir, $entry->bookId);
                $token = DownloadToken::findActiveForUserBook($this->pdo, (int) $userId, $entry->bookId);
                $entries[] = [
                    'book'         => $book,
                    'entry'        => $entry,
                    'token'        => $token,
                    'can_download' => $token !== null && $token->isValid(),
                ];
            }
        }

        return $this->renderer->render($response, 'library/index.php', [
            'title'   => 'Minha Biblioteca — TonBooks',
            'page'    => 'library',
            'entries' => $entries,
            'session' => $this->session,
        ]);
    }

    /** POST /api/library/regenerate */
    public function regenerateToken(Request $request, Response $response): Response
    {
        $body   = (array) $request->getParsedBody();
        $bookId = trim((string) ($body['book_id'] ?? ''));
        $userId = (int) $request->getAttribute('user_id');

        if (!UserLibrary::owns($this->pdo, $userId, $bookId)) {
            return $this->json($response, ['error' => 'Livro não está na sua biblioteca.'], 403);
        }

        // Revogar tokens anteriores
        DownloadToken::revokeForUserBook($this->pdo, $userId, $bookId);

        // Gerar novo token (48h, 3 downloads)
        $token = DownloadToken::create(
            pdo:       $this->pdo,
            userId:    $userId,
            orderId:   0, // regenerado, sem pedido específico
            bookId:    $bookId,
            expiresAt: time() + (48 * 3600),
        );

        $appUrl = rtrim($_ENV['APP_URL'] ?? '', '/');
        return $this->json($response, [
            'ok'  => true,
            'url' => $appUrl . '/download/' . $token->token,
        ]);
    }

    /** @param array<string, mixed> $data */
    private function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write((string) json_encode($data));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
