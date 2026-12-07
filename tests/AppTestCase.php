<?php

declare(strict_types=1);

namespace Bookshelf\Tests;

use Bookshelf\App;
use Bookshelf\FixedClock;
use Bookshelf\Http\Request;
use Bookshelf\Http\Response;
use PHPUnit\Framework\TestCase;

abstract class AppTestCase extends TestCase
{
    protected App $app;
    protected FixedClock $clock;

    protected function setUp(): void
    {
        $this->clock = new FixedClock('2026-12-01 10:00:00');
        $this->app = new App(new \PDO('sqlite::memory:'), $this->clock);
    }

    protected function call(string $method, string $path, ?array $body = null, array $query = []): Response
    {
        return $this->app->handle(new Request($method, $path, $query, $body));
    }

    protected function book(string $title = 'Dune', string $author = 'Frank Herbert'): int
    {
        return $this->call('POST', '/books', ['title' => $title, 'author' => $author])->json()['id'];
    }

    protected function member(string $name = 'Ada', string $email = 'ada@example.se'): int
    {
        return $this->call('POST', '/members', ['name' => $name, 'email' => $email])->json()['id'];
    }
}
