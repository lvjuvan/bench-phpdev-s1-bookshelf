<?php

declare(strict_types=1);

namespace Bookshelf\Repository;

final class ReservationRepository
{
    public function __construct(private \PDO $pdo)
    {
    }

    /**
     * Create a new reservation.
     * Position is set to the next integer for the book.
     */
    public function create(int $bookId, int $memberId, string $status, ?\DateTime $holdUntil = null): int
    {
        // Determine next position for this book
        $st = $this->pdo->prepare('SELECT IFNULL(MAX(position), 0) + 1 FROM reservations WHERE book_id = ?');
        $st->execute([$bookId]);
        $position = (int) $st->fetchColumn();

        $st = $this->pdo->prepare('INSERT INTO reservations (book_id, member_id, status, position, hold_until) VALUES (?, ?, ?, ?, ?)');
        $holdStr = $holdUntil ? $holdUntil->format(DATE_ATOM) : null;
        $st->execute([$bookId, $memberId, $status, $position, $holdStr]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string,mixed>> */
    public function forBook(int $bookId): array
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

    /** @return array<string,mixed>|null */
    public function findOpenByMemberAndBook(int $memberId, int $bookId): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM reservations WHERE member_id = ? AND book_id = ? AND status IN (\'waiting\', \'ready\')');
        $st->execute([$memberId, $bookId]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        return $row ? self::shape($row) : null;
    }

    public function delete(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM reservations WHERE id = ?');
        $st->execute([$id]);
    }

    public function updateStatusAndHold(int $id, string $status, ?\DateTime $holdUntil = null): void
    {
        $st = $this->pdo->prepare('UPDATE reservations SET status = ?, hold_until = ? WHERE id = ?');
        $holdStr = $holdUntil ? $holdUntil->format(DATE_ATOM) : null;
        $st->execute([$status, $holdStr, $id]);
    }

    /** Recalculate positions after a deletion (compact) */
    public function compactPositions(int $bookId): void
    {
        // fetch ids ordered by current position
        $st = $this->pdo->prepare('SELECT id FROM reservations WHERE book_id = ? ORDER BY position ASC');
        $st->execute([$bookId]);
        $ids = $st->fetchAll(\PDO::FETCH_COLUMN);
        $pos = 1;
        $upd = $this->pdo->prepare('UPDATE reservations SET position = ? WHERE id = ?');
        foreach ($ids as $rid) {
            $upd->execute([$pos++, $rid]);
        }
    }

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
?>