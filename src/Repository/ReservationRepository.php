<?php

declare(strict_types=1);

namespace Bookshelf\Repository;

final class ReservationRepository
{
    public function __construct(private \PDO $pdo)
    {
    }

    public function create(int $bookId, int $memberId, string $status, int $position, ?string $holdUntil = null): int
    {
        $st = $this->pdo->prepare('INSERT INTO reservations (book_id, member_id, status, position, hold_until) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$bookId, $memberId, $status, $position, $holdUntil]);
        return (int) $this->pdo->lastInsertId();
    }

    public function listByBook(int $bookId): array
    {
        $st = $this->pdo->prepare('SELECT * FROM reservations WHERE book_id = ? ORDER BY position ASC');
        $st->execute([$bookId]);
        return array_map([self::class, 'shape'], $st->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM reservations WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        return $row ? self::shape($row) : null;
    }

    public function delete(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM reservations WHERE id = ?');
        $st->execute([$id]);
    }

    public function nextWaiting(int $bookId): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM reservations WHERE book_id = ? AND status = "waiting" ORDER BY position ASC LIMIT 1');
        $st->execute([$bookId]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        return $row ? self::shape($row) : null;
    }

    public function updateStatus(int $id, string $status, ?string $holdUntil = null): void
    {
        $st = $this->pdo->prepare('UPDATE reservations SET status = ?, hold_until = ? WHERE id = ?');
        $st->execute([$status, $holdUntil, $id]);
    }

    /** @param array<string,mixed> $row */
    private static function shape(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'book_id' => (int) $row['book_id'],
            'member_id' => (int) $row['member_id'],
            'status' => $row['status'],
            'position' => (int) $row['position'],
            'hold_until' => $row['hold_until'],
        ];
    }
}
