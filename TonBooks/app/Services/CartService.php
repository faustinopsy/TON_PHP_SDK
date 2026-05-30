<?php
declare(strict_types=1);

namespace TonBooks\Services;

use PDO;
use TonBooks\Core\Session;
use TonBooks\Models\Book;
use TonBooks\Models\UserLibrary;

/**
 * Gerencia o carrinho de compras em sessão PHP.
 * SRP: apenas manipular o carrinho.
 */
final class CartService
{
    public function __construct(
        private readonly Session $session,
        private readonly PDO     $pdo,
    ) {}

    /**
     * Adiciona um livro ao carrinho.
     * @throws \InvalidArgumentException se o livro já foi comprado
     */
    public function add(string $bookId, int $userId, string $rootDir): void
    {
        // Verificar se já comprou
        if (UserLibrary::owns($this->pdo, $userId, $bookId)) {
            throw new \InvalidArgumentException("Ebook '{$bookId}' já está na sua biblioteca.");
        }

        $cart = $this->getCart();

        if (isset($cart[$bookId])) {
            return; // já no carrinho
        }

        $book = Book::findById($rootDir, $bookId)
            ?? throw new \InvalidArgumentException("Ebook '{$bookId}' não encontrado.");

        $cart[$bookId] = [
            'book_id'    => $bookId,
            'title'      => $book->title,
            'price_usd'  => $book->priceUsd,
            'cover_color'=> $book->coverColor,
        ];

        $this->session->set('cart', $cart);
    }

    public function remove(string $bookId): void
    {
        $cart = $this->getCart();
        unset($cart[$bookId]);
        $this->session->set('cart', $cart);
    }

    public function clear(): void
    {
        $this->session->set('cart', []);
    }

    /** @return array<string, array{book_id:string,title:string,price_usd:float,cover_color:string}> */
    public function getCart(): array
    {
        return $this->session->get('cart', []);
    }

    public function isEmpty(): bool
    {
        return empty($this->getCart());
    }

    public function count(): int
    {
        return count($this->getCart());
    }

    public function totalUsd(): float
    {
        return array_sum(array_column($this->getCart(), 'price_usd'));
    }
}
