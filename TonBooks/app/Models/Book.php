<?php
declare(strict_types=1);

namespace TonBooks\Models;

use RuntimeException;

/**
 * Entidade Book — carregada do catalog.json.
 * Sem banco de dados — o catálogo é um arquivo JSON.
 */
final class Book
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $subtitle,
        public readonly string $description,
        public readonly float  $priceUsd,
        public readonly int    $pages,
        public readonly string $file,
        public readonly string $coverColor,
        /** @var string[] */
        public readonly array  $topics,
    ) {}

    // ── Factory ───────────────────────────────────────────────────────────

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id:          (string) ($data['id'] ?? ''),
            title:       (string) ($data['title'] ?? ''),
            subtitle:    (string) ($data['subtitle'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            priceUsd:    (float) ($data['price_usd'] ?? 0),
            pages:       (int) ($data['pages'] ?? 0),
            file:        (string) ($data['file'] ?? ''),
            coverColor:  (string) ($data['cover_color'] ?? '#0088cc'),
            topics:      (array) ($data['topics'] ?? []),
        );
    }

    // ── Repository ────────────────────────────────────────────────────────

    /** @return Book[] */
    public static function all(string $rootDir): array
    {
        $path = $rootDir . '/storage/catalog.json';

        if (!file_exists($path)) {
            return [];
        }

        $json = file_get_contents($path);
        if ($json === false) {
            return [];
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }

        return array_map(fn(array $item) => self::fromArray($item), $data);
    }

    public static function findById(string $rootDir, string $id): ?self
    {
        foreach (self::all($rootDir) as $book) {
            if ($book->id === $id) {
                return $book;
            }
        }
        return null;
    }

    /** Emoji de capa baseado no topic do livro */
    public function coverEmoji(): string
    {
        return match(true) {
            str_contains(strtolower($this->title), 'ton')    => '⛓️',
            str_contains(strtolower($this->title), 'sdk')    => '🔧',
            str_contains(strtolower($this->title), 'web3')   => '🌐',
            str_contains(strtolower($this->title), 'php')    => '🐘',
            str_contains(strtolower($this->title), 'smart')  => '📜',
            default                                           => '📚',
        };
    }
}
