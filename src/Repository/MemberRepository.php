<?php

declare(strict_types=1);

namespace Bookshelf\Repository;

final class MemberRepository
{
    public function __construct(private \PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id, name, email FROM members WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        return $row ? ['id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['email']] : null;
    }

    public function create(string $name, string $email): int
    {
        $st = $this->pdo->prepare('INSERT INTO members (name, email) VALUES (?, ?)');
        $st->execute([$name, strtolower($email)]);
        return (int) $this->pdo->lastInsertId();
    }

    public function emailTaken(string $email): bool
    {
        $st = $this->pdo->prepare('SELECT 1 FROM members WHERE email = ?');
        $st->execute([strtolower($email)]);
        return (bool) $st->fetchColumn();
    }
}
