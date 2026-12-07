<?php

declare(strict_types=1);

namespace Bookshelf\Tests;

final class BooksTest extends AppTestCase
{
    public function testCreateAndShow(): void
    {
        $r = $this->call('POST', '/books', ['title' => ' Dune ', 'author' => 'Frank Herbert', 'isbn' => '978-0-441-17271-9']);
        self::assertSame(201, $r->status);
        self::assertSame('Dune', $r->json()['title']);
        self::assertSame('9780441172719', $r->json()['isbn']);
        self::assertTrue($r->json()['available']);
        self::assertSame('/books/' . $r->json()['id'], $r->headers['Location']);
        self::assertSame('Dune', $this->call('GET', '/books/' . $r->json()['id'])->json()['title']);
    }

    public function testListIsSortedByTitle(): void
    {
        $this->book('neuromancer', 'William Gibson');
        $this->book('Dune');
        $this->book('Accelerando', 'Charles Stross');
        $titles = array_column($this->call('GET', '/books')->json(), 'title');
        self::assertSame(['Accelerando', 'Dune', 'neuromancer'], $titles);
    }

    public function testValidation(): void
    {
        self::assertSame(400, $this->call('POST', '/books', ['title' => '', 'author' => 'x'])->status);
        self::assertSame(400, $this->call('POST', '/books', ['author' => 'x'])->status);
        self::assertSame(400, $this->call('POST', '/books')->status);
        self::assertSame(404, $this->call('GET', '/books/99')->status);
        self::assertSame(404, $this->call('DELETE', '/books')->status);
    }
}
