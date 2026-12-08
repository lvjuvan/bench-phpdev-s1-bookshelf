<?php

declare(strict_types=1);

namespace Bookshelf;

use Bookshelf\Repository\BookRepository;
use Bookshelf\Repository\LoanRepository;
use Bookshelf\Repository\MemberRepository;
use Bookshelf\Repository\ReservationRepository;

final class LoanService
{
    public const LOAN_DAYS = 14;
    public const FEE_PER_DAY = 5;
    public const MAX_FEE = 100;

    public function __construct(
        private BookRepository $books,
        private MemberRepository $members,
        private LoanRepository $loans,
        private ReservationRepository $reservations,
        private Clock $clock,
    ) {
        }


    /** @return array<string, mixed> the new loan */
    public function lend(int $bookId, int $memberId): array
    {
        if ($this->books->find($bookId) === null) {
            throw new HttpError(404, "no book $bookId");
        }
        if ($this->members->find($memberId) === null) {
            throw new HttpError(404, "no member $memberId");
        }
        if ($this->loans->openLoanForBook($bookId) !== null) {
            throw new HttpError(409, 'the book is already lent out');
        }
        // handle reservations
        $this->refreshReservations($bookId);
        $ready = null;
        foreach ($this->reservations->listByBook($bookId) as $r) {
            if ($r['status'] === 'ready') {
                $ready = $r;
                break;
            }
        }
        if ($ready !== null && $ready['member_id'] !== $memberId) {
            throw new HttpError(409, 'book is reserved for another member');
        }
        $now = $this->clock->now();
        $due = $now->modify('+' . self::LOAN_DAYS . ' days')->setTime(23, 59, 59);
        $id = $this->loans->create($bookId, $memberId, $now->format(DATE_ATOM), $due->format(DATE_ATOM));
        // if there was a ready reservation, delete it (fulfilled)
        if ($ready !== null) {
            $this->reservations->delete($ready['id']);
        }
        return $this->loans->find($id);
    }

    /** @return array<string, mixed> the returned loan, with its fee */
    public function giveBack(int $loanId): array
    {
        $loan = $this->loans->find($loanId);
        if ($loan === null) {
            throw new HttpError(404, "no loan $loanId");
        }
        if ($loan['returned_at'] !== null) {
            throw new HttpError(409, 'the loan is already returned');
        }
        $now = $this->clock->now();
        $this->loans->markReturned($loanId, $now->format(DATE_ATOM), $this->fee(new \DateTime($loan['due_at']), $now));
        $this->refreshReservations($loan['book_id']);
        return $this->loans->find($loanId);
    }

    /** 5 SEK per started day after the due date, at most 100. */
    public function fee(\DateTime $due, \DateTime $returned): int
    {
        if ($returned < $due) {
            return 0;
        }
        $days = (int) ceil(($returned->getTimestamp() - $due->getTimestamp()) / 86400);
        return min(self::MAX_FEE, max(1, $days) * self::FEE_PER_DAY);
    }

    public function refreshReservations(int $bookId): void
    {
        $now = $this->clock->now();
        // expire ready reservations past hold_until
        foreach ($this->reservations->listByBook($bookId) as $r) {
            if ($r['status'] === 'ready' && $r['hold_until'] !== null && new \DateTime($r['hold_until']) < $now) {
                // delete expired reservation
                $this->reservations->delete($r['id']);
            }
        }
        // promote next waiting to ready if none ready
        $hasReady = false;
        foreach ($this->reservations->listByBook($bookId) as $r) {
            if ($r['status'] === 'ready') {
                $hasReady = true;
                break;
            }
        }
        if (!$hasReady) {
            $next = $this->reservations->nextWaiting($bookId);
            if ($next !== null) {
                $holdUntil = $now->modify('+48 hours')->format(DATE_ATOM);
                $this->reservations->updateStatus($next['id'], 'ready', $holdUntil);
            }
        }
    }

}
