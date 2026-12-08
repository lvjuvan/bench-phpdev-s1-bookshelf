<?php

declare(strict_types=1);

namespace Bookshelf\Tests;

final class LoansTest extends AppTestCase
{
    public function testLendAndReturnOnTime(): void
    {
        $book = $this->book();
        $member = $this->member();
        $r = $this->call('POST', '/loans', ['book_id' => $book, 'member_id' => $member]);
        self::assertSame(201, $r->status);
        self::assertSame('2026-12-15T23:59:59+01:00', $r->json()['due_at']);
        self::assertFalse($this->call('GET', "/books/$book")->json()['available']);

        $this->clock->advance('+3 days');
        $back = $this->call('POST', '/loans/' . $r->json()['id'] . '/return');
        self::assertSame(200, $back->status);
        self::assertSame(0, $back->json()['fee']);
        self::assertTrue($this->call('GET', "/books/$book")->json()['available']);
    }

    public function testBookCanOnlyBeLentOnce(): void
    {
        $book = $this->book();
        $this->call('POST', '/loans', ['book_id' => $book, 'member_id' => $this->member()]);
        $r = $this->call('POST', '/loans', ['book_id' => $book, 'member_id' => $this->member('Bo', 'bo@example.se')]);
        self::assertSame(409, $r->status);
    }

    public function testLateReturnCostsPerStartedDayCapped(): void
    {
        $member = $this->member();
        $loan = $this->call('POST', '/loans', ['book_id' => $this->book(), 'member_id' => $member])->json();
        $this->clock->set('2026-12-18 09:00:00');            // 2 days and 9 hours late
        self::assertSame(15, $this->call('POST', "/loans/{$loan['id']}/return")->json()['fee']);

        $loan2 = $this->call('POST', '/loans', ['book_id' => $this->book('Emma', 'Jane Austen'), 'member_id' => $member])->json();
        $this->clock->set('2027-03-01 12:00:00');
        self::assertSame(100, $this->call('POST', "/loans/{$loan2['id']}/return")->json()['fee']);
    }

    public function testMemberLoansNewestFirst(): void
    {
        $member = $this->member();
        $a = $this->call('POST', '/loans', ['book_id' => $this->book(), 'member_id' => $member])->json()['id'];
        $this->clock->advance('+1 day');
        $b = $this->call('POST', '/loans', ['book_id' => $this->book('Emma', 'Jane Austen'), 'member_id' => $member])->json()['id'];
        self::assertSame([$b, $a], array_column($this->call('GET', "/members/$member/loans")->json(), 'id'));
    }

    public function testLoanedAtIsNow(): void
    {
        $book = $this->book();
        $member = $this->member();
        $r = $this->call('POST', '/loans', ['book_id' => $book, 'member_id' => $member]);
        self::assertSame(201, $r->status);
        self::assertSame('2026-12-01T10:00:00+01:00', $r->json()['loaned_at']);
    }

    public function testReturnExactlyAtDueIsFree(): void
    {
        $book = $this->book();
        $member = $this->member();
        $loanId = $this->call('POST', '/loans', ['book_id' => $book, 'member_id' => $member])->json()['id'];
        $this->clock->set('2026-12-15 23:59:59');
        $back = $this->call('POST', "/loans/{$loanId}/return");
        self::assertSame(200, $back->status);
        self::assertSame(0, $back->json()['fee']);
    }

    public function testErrors(): void
    {
        self::assertSame(404, $this->call('POST', '/loans', ['book_id' => 5, 'member_id' => $this->member()])->status);
        self::assertSame(400, $this->call('POST', '/loans', ['book_id' => '1', 'member_id' => 1])->status);
        self::assertSame(404, $this->call('POST', '/loans/9/return')->status);
        self::assertSame(409, $this->call('POST', '/members', ['name' => 'X', 'email' => 'ADA@example.se'])->status);
    }
}
