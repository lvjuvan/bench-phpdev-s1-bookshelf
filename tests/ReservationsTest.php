<?php

declare(strict_types=1);

namespace Bookshelf\Tests;

final class ReservationsTest extends AppTestCase
{
    public function testReservationWorkflow(): void
    {
        $book = $this->book();
        $memberA = $this->member('Alice', 'alice@example.com');
        $memberB = $this->member('Bob', 'bob@example.com');
        $memberC = $this->member('Carol', 'carol@example.com');

        // Lend the book to Alice
        $loanResp = $this->call('POST', '/loans', ['book_id' => $book, 'member_id' => $memberA]);
        $loanId = $loanResp->json()['id'];

        // Bob makes a reservation (book is lent out)
        $resB = $this->call('POST', "/books/{$book}/reservations", ['member_id' => $memberB]);
        self::assertSame(201, $resB->status);
        self::assertSame('waiting', $resB->json()['status']);
        self::assertSame(1, $resB->json()['position']);

        // Carol makes a reservation
        $resC = $this->call('POST', "/books/{$book}/reservations", ['member_id' => $memberC]);
        self::assertSame(201, $resC->status);
        self::assertSame('waiting', $resC->json()['status']);
        self::assertSame(2, $resC->json()['position']);

        // Queue should contain both waiting reservations
        $queue = $this->call('GET', "/books/{$book}/reservations")->json();
        self::assertCount(2, $queue);
        self::assertSame('waiting', $queue[0]['status']);
        self::assertSame('waiting', $queue[1]['status']);

        // Return the loan; first reservation should become ready
        $this->call('POST', "/loans/{$loanId}/return");
        $queueAfterReturn = $this->call('GET', "/books/{$book}/reservations")->json();
        self::assertSame('ready', $queueAfterReturn[0]['status']);
        self::assertNotNull($queueAfterReturn[0]['hold_until']);
        self::assertSame('waiting', $queueAfterReturn[1]['status']);

        // Cancel the ready reservation; Bob's reservation is removed and Carol becomes ready
        $this->call('DELETE', "/reservations/{$queueAfterReturn[0]['id']}");
        $queueAfterCancel = $this->call('GET', "/books/{$book}/reservations")->json();
        self::assertCount(1, $queueAfterCancel);
        self::assertSame('ready', $queueAfterCancel[0]['status']);
        self::assertEquals($memberC, $queueAfterCancel[0]['member_id']);

        // Advance clock beyond hold_until to trigger expiration
        $this->clock->advance('+49 hours');
        $queueAfterExpire = $this->call('GET', "/books/{$book}/reservations")->json();
        self::assertCount(0, $queueAfterExpire);
    }
}
