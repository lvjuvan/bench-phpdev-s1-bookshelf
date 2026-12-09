<?php

declare(strict_types=1);

namespace Bookshelf\Repository;

final class BookRepository
{
    public function __construct(private \PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $sql = 'SELECT b.*, NOT EXISTS (SELECT 1 FROM loans l WHERE l.book_id = b.id AND l.returned_at IS NULL) AND NOT EXISTS (SELECT 1 FROM reservations r WHERE r.book_id = b.id AND r.status = \'ready\') AS available
                FROM books b ORDER BY b.title COLLATE NOCASE, b.id';
        return array_map([self::class, 'shape'], $this->pdo->query($sql)->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT b.*, NOT EXISTS (SELECT 1 FROM loans l WHERE l.book_id = b.id AND l.returned_at IS NULL) AND NOT EXISTS (SELECT 1 FROM reservations r WHERE r.book_id = b.id AND r.status = \'ready\') AS available
                                   FROM books b WHERE b.id = ?');
        $st->execute([$id]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        return $row ? self::shape($row) : null;
    }

    public function create(string $title, string $author, ?string $isbn, string $createdAt): int
    {
        $st = $this->pdo->prepare('INSERT INTO books (title, author, isbn, created_at) VALUES (?, ?, ?, ?)');
        $st->execute([$title, $author, $isbn, $createdAt]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private static function shape(array $row): array
    {
        return [
            'id' => (int) $row['id'], 'title' => $row['title'], 'author' => $row['author'],
            'isbn' => $row['isbn'], 'available' => (bool) $row['available'],
        ];
    }
}
