<?php

declare(strict_types=1);

namespace Bookshelf;

final class Schema
{
    public static function create(\PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS books (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL, author TEXT NOT NULL, isbn TEXT,
            created_at TEXT NOT NULL)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL, email TEXT NOT NULL UNIQUE)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS loans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            book_id INTEGER NOT NULL REFERENCES books(id),
            member_id INTEGER NOT NULL REFERENCES members(id),
            loaned_at TEXT NOT NULL, due_at TEXT NOT NULL,
            returned_at TEXT, fee INTEGER)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS reservations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            book_id INTEGER NOT NULL REFERENCES books(id),
            member_id INTEGER NOT NULL REFERENCES members(id),
            status TEXT NOT NULL CHECK (status IN ("waiting","ready")),
            position INTEGER NOT NULL,
            hold_until TEXT)');
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            book_id INTEGER NOT NULL REFERENCES books(id),
            member_id INTEGER NOT NULL REFERENCES members(id),
            loaned_at TEXT NOT NULL, due_at TEXT NOT NULL,
            returned_at TEXT, fee INTEGER)');
    }
}
