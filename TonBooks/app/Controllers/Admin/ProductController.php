<?php
declare(strict_types=1);

namespace TonBooks\Controllers\Admin;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;
use TonBooks\Models\Book;

/**
 * Gerencia o catálogo de ebooks (storage/catalog.json) pelo painel admin.
 */
final class ProductController
{
    public function __construct(
        private readonly Renderer $renderer,
        private readonly string   $rootDir,
    ) {}

    private function catalogPath(): string
    {
        return $this->rootDir . '/storage/catalog.json';
    }

    /** @return array<int, array<string, mixed>> */
    private function readCatalog(): array
    {
        $path = $this->catalogPath();
        if (!file_exists($path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    /** @param array<int, array<string, mixed>> $catalog */
    private function writeCatalog(array $catalog): bool
    {
        $json = json_encode(array_values($catalog), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return file_put_contents($this->catalogPath(), $json) !== false;
    }

    /** GET /admin/products */
    public function index(Request $request, Response $response): Response
    {
        return $this->renderer->render($response, 'admin/products.php', [
            'title' => 'Produtos — TonBooks Admin',
            'page'  => 'admin',
            'books' => Book::all($this->rootDir),
        ], 'admin/layout.php');
    }

    /** GET /admin/products/new */
    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->render($response, 'admin/product-form.php', [
            'title'  => 'Novo Produto — TonBooks Admin',
            'page'   => 'admin',
            'book'   => null,
            'errors' => [],
            'old'    => [],
        ], 'admin/layout.php');
    }

    /** POST /admin/products */
    public function store(Request $request, Response $response): Response
    {
        $body   = (array) $request->getParsedBody();
        $errors = $this->validate($body);

        if (!empty($errors)) {
            return $this->renderer->render($response->withStatus(422), 'admin/product-form.php', [
                'title'  => 'Novo Produto — TonBooks Admin',
                'page'   => 'admin',
                'book'   => null,
                'errors' => $errors,
                'old'    => $body,
            ], 'admin/layout.php');
        }

        $catalog  = $this->readCatalog();
        $id       = $this->slugify((string) ($body['title'] ?? ''));
        $existing = array_column($catalog, 'id');
        $base = $id;
        $i    = 1;
        while (in_array($id, $existing, true)) {
            $id = $base . '-' . $i++;
        }

        $catalog[] = $this->buildEntry($id, $body);
        $this->writeCatalog($catalog);

        return $response->withStatus(302)->withHeader('Location', '/admin/products?created=1');
    }

    /** GET /admin/products/{id}/edit */
    public function edit(Request $request, Response $response, array $args): Response
    {
        $book = Book::findById($this->rootDir, $args['id'] ?? '');

        if (!$book) {
            return $response->withStatus(302)->withHeader('Location', '/admin/products');
        }

        return $this->renderer->render($response, 'admin/product-form.php', [
            'title'  => 'Editar Produto — TonBooks Admin',
            'page'   => 'admin',
            'book'   => $book,
            'errors' => [],
            'old'    => [],
        ], 'admin/layout.php');
    }

    /** POST /admin/products/{id} */
    public function update(Request $request, Response $response, array $args): Response
    {
        $id     = $args['id'] ?? '';
        $body   = (array) $request->getParsedBody();
        $errors = $this->validate($body);

        if (!empty($errors)) {
            $book = Book::findById($this->rootDir, $id);
            return $this->renderer->render($response->withStatus(422), 'admin/product-form.php', [
                'title'  => 'Editar Produto — TonBooks Admin',
                'page'   => 'admin',
                'book'   => $book,
                'errors' => $errors,
                'old'    => $body,
            ], 'admin/layout.php');
        }

        $catalog = $this->readCatalog();
        foreach ($catalog as &$entry) {
            if (($entry['id'] ?? '') === $id) {
                $entry = $this->buildEntry($id, $body);
                break;
            }
        }
        unset($entry);
        $this->writeCatalog($catalog);

        return $response->withStatus(302)->withHeader('Location', '/admin/products?updated=1');
    }

    /** POST /admin/products/{id}/delete */
    public function destroy(Request $request, Response $response, array $args): Response
    {
        $id      = $args['id'] ?? '';
        $catalog = $this->readCatalog();
        $catalog = array_values(array_filter($catalog, fn($e) => ($e['id'] ?? '') !== $id));
        $this->writeCatalog($catalog);

        return $response->withStatus(302)->withHeader('Location', '/admin/products?deleted=1');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @param array<string, mixed> $body */
    private function validate(array $body): array
    {
        $errors = [];
        if (empty(trim((string) ($body['title'] ?? '')))) {
            $errors['title'] = 'Título é obrigatório.';
        }
        if (empty(trim((string) ($body['file'] ?? '')))) {
            $errors['file'] = 'Nome do arquivo PDF é obrigatório.';
        }
        $price = (float) str_replace(',', '.', (string) ($body['price_usd'] ?? '0'));
        if ($price <= 0) {
            $errors['price_usd'] = 'Preço deve ser maior que zero.';
        }
        if ((int) ($body['pages'] ?? 0) <= 0) {
            $errors['pages'] = 'Número de páginas deve ser maior que zero.';
        }
        return $errors;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function buildEntry(string $id, array $body): array
    {
        $topicsRaw = trim((string) ($body['topics'] ?? ''));
        $topics    = $topicsRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $topicsRaw))))
            : [];

        return [
            'id'          => $id,
            'title'       => trim((string) ($body['title'] ?? '')),
            'subtitle'    => trim((string) ($body['subtitle'] ?? '')),
            'description' => trim((string) ($body['description'] ?? '')),
            'price_usd'   => (float) str_replace(',', '.', (string) ($body['price_usd'] ?? '0')),
            'pages'       => (int) ($body['pages'] ?? 0),
            'file'        => trim((string) ($body['file'] ?? '')),
            'cover_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($body['cover_color'] ?? ''))
                             ? (string) $body['cover_color']
                             : '#0088cc',
            'topics'      => $topics,
        ];
    }

    private function slugify(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? $text;
        return trim($text, '-');
    }
}
