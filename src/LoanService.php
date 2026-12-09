<?php

declare(strict_types=1);

namespace Bookshelf;

use Bookshelf\Repository\BookRepository;
use Bookshelf\Repository\LoanRepository;
use Bookshelf\Repository\MemberRepository;

final class LoanService
{
    public const LOAN_DAYS = 14;
    public const FEE_PER_DAY = 5;
    public const MAX_FEE = 100;

    public function __construct(
        private BookRepository $books,
        private MemberRepository $members,
        private LoanRepository $loans,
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
        $now = $this->clock->now();
        $loanedAt = clone $now;
        $due = (clone $now)->modify('+' . self::LOAN_DAYS . ' days')->setTime(23, 59, 59);
        $id = $this->loans->create($bookId, $memberId, $loanedAt->format(DATE_ATOM), $due->format(DATE_ATOM));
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
        return $this->loans->find($loanId);
    }

    /** 5 SEK per started day after the due date, at most 100. */
    public function fee(\DateTime $due, \DateTime $returned): int
    {
        if ($returned <= $due) {
            return 0;
        }
        $days = (int) ceil(($returned->getTimestamp() - $due->getTimestamp()) / 86400);
        return min(self::MAX_FEE, max(1, $days) * self::FEE_PER_DAY);
    }
}
