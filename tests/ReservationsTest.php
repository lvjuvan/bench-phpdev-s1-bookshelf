<?php

declare(strict_types=1);

namespace Bookshelf\Tests;

final class ReservationsTest extends AppTestCase
{
    public function testReservationFlow(): void
    {
        // create book and member
        $book = $this->call('POST', '/books', ['title' => 'Dune', 'author' => 'Frank Herbert']);
        $member1 = $this->call('POST', '/members', ['name' => 'Alice', 'email' => 'alice@example.com']);
        $member2 = $this->call('POST', '/members', ['name' => 'Bob', 'email' => 'bob@example.com']);
        // lend book to member1
        $loan = $this->call('POST', '/loans', ['book_id' => $book->json()['id'], 'member_id' => $member1->json()['id']]);
        // member2 makes reservation
        $res = $this->call('POST', "/books/{$book->json()['id']}/reservations", ['member_id' => $member2->json()['id']]);
        self::assertSame(201, $res->status);
        // return book triggers hold for member2
        $this->call('POST', "/loans/{$loan->json()['id']}/return");
        $bookInfo = $this->call('GET', "/books/{$book->json()['id']}")->json();
        self::assertFalse($bookInfo['available']);
        // member2 borrows the held book
        $loan2 = $this->call('POST', '/loans', ['book_id' => $book->json()['id'], 'member_id' => $member2->json()['id']]);
        self::assertSame(201, $loan2->status);
        // reservation queue should be empty
        $queue = $this->call('GET', "/books/{$book->json()['id']}/reservations")->json();
        self::assertCount(0, $queue);
    }
}
