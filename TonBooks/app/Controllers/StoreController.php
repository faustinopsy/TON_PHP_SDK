<?php
declare(strict_types=1);

namespace TonBooks\Controllers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;
use TonBooks\Core\Session;
use TonBooks\Models\Book;
use TonBooks\Models\UserLibrary;

/**
 * Vitrine de ebooks (página principal).
 */
final class StoreController
{
    public function __construct(
        private readonly PDO      $pdo,
        private readonly Session  $session,
        private readonly Renderer $renderer,
    ) {}

    public function index(Request $request, Response $response): Response
    {
        $rootDir = dirname(__DIR__, 2);
        $books   = Book::all($rootDir);
        $userId  = $this->session->get('user_id');

        // Marcar livros já comprados
        $ownedIds = $userId ? UserLibrary::bookIds($this->pdo, (int) $userId) : [];

        return $this->renderer->render($response, 'store/index.php', [
            'title'     => 'TonBooks — Loja de Ebooks com Pagamento TON',
            'page'      => 'store',
            'books'     => $books,
            'ownedIds'  => $ownedIds,
            'session'   => $this->session,
            'cartCount' => count($this->session->get('cart', [])),
        ]);
    }
}
