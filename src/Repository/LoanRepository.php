<?php

declare(strict_types=1);

namespace Bookshelf\Repository;

final class LoanRepository
{
    public function __construct(private \PDO $pdo)
    {
    }

    public function create(int $bookId, int $memberId, string $loanedAt, string $dueAt): int
    {
        $st = $this->pdo->prepare('INSERT INTO loans (book_id, member_id, loaned_at, due_at) VALUES (?, ?, ?, ?)');
        $st->execute([$bookId, $memberId, $loanedAt, $dueAt]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM loans WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        return $row ? self::shape($row) : null;
    }

    public function openLoanForBook(int $bookId): ?int
    {
        $st = $this->pdo->prepare('SELECT id FROM loans WHERE book_id = ? AND returned_at IS NULL');
        $st->execute([$bookId]);
        $id = $st->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function markReturned(int $id, string $returnedAt, int $fee): void
    {
        $st = $this->pdo->prepare('UPDATE loans SET returned_at = ?, fee = ? WHERE id = ?');
        $st->execute([$returnedAt, $fee, $id]);
    }

    /** @return list<array<string, mixed>> */
    public function forMember(int $memberId): array
    {
        $st = $this->pdo->prepare('SELECT * FROM loans WHERE member_id = ? ORDER BY loaned_at DESC, id DESC');
        $st->execute([$memberId]);
        return array_map([self::class, 'shape'], $st->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private static function shape(array $row): array
    {
        return [
            'id' => (int) $row['id'], 'book_id' => (int) $row['book_id'], 'member_id' => (int) $row['member_id'],
            'loaned_at' => $row['loaned_at'], 'due_at' => $row['due_at'],
            'returned_at' => $row['returned_at'], 'fee' => $row['fee'] === null ? null : (int) $row['fee'],
        ];
    }
}
