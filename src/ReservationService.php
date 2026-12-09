<?php

declare(strict_types=1);

namespace Bookshelf;

use Bookshelf\Repository\ReservationRepository;
use Bookshelf\Repository\LoanRepository;
use Bookshelf\Repository\BookRepository;
use Bookshelf\Repository\MemberRepository;

final class ReservationService
{
    private const HOLD_HOURS = 48;

    public function __construct(
        private ReservationRepository $reservations,
        private LoanRepository $loans,
        private BookRepository $books,
        private MemberRepository $members,
        private Clock $clock,
    ) {
    }

    /** Create a reservation, returns the reservation record */
    public function create(int $bookId, int $memberId): array
    {
        // Validate book exists
        $book = $this->books->find($bookId);
        if ($book === null) {
            throw new HttpError(404, "no book $bookId");
        }
        // Validate member exists
        if ($this->members->find($memberId) === null) {
            throw new HttpError(404, "no member $memberId");
        }
        // Book must not be available (i.e., lent out or held)
        if ($book['available']) {
            throw new HttpError(409, 'book is available');
        }
        // Member must not already have an open reservation for this book
        if ($this->reservations->findOpenByMemberAndBook($memberId, $bookId) !== null) {
            throw new HttpError(409, 'member already has an open reservation for this book');
        }
        // Member must not currently have an active loan for this book
        foreach ($this->loans->forMember($memberId) as $loan) {
            if ($loan['book_id'] === $bookId && $loan['returned_at'] === null) {
                throw new HttpError(409, 'member currently borrows this book');
            }
        }
        // Create as waiting; hold_until null
        $id = $this->reservations->create($bookId, $memberId, 'waiting');
        return $this->reservations->find($id);
    }

    /** Get the reservation queue for a book, handling expirations */
    public function queue(int $bookId): array
    {
        // Expire any holds that have passed without promoting a new ready reservation.
        $this->expireOnly($bookId);
        return $this->reservations->forBook($bookId);
    }

    /** Called when a book is returned to possibly promote a waiting reservation */
    public function handleReturn(int $bookId): void
    {
        // Ensure any expired holds are cleared first
        $this->expireAndPromote($bookId);
        // Find first waiting reservation
        $queue = $this->reservations->forBook($bookId);
        foreach ($queue as $res) {
            if ($res['status'] === 'waiting') {
                // Promote to ready
                $holdUntil = $this->clock->now()->modify('+' . self::HOLD_HOURS . ' hours');
                $this->reservations->updateStatusAndHold($res['id'], 'ready', $holdUntil);
                break;
            }
        }
    }

    /** Cancel a reservation, adjusting queue */
    public function cancel(int $reservationId): void
    {
        $res = $this->reservations->find($reservationId);
        if ($res === null) {
            throw new HttpError(404, "no reservation $reservationId");
        }
        $bookId = $res['book_id'];
        $wasReady = $res['status'] === 'ready';
        $this->reservations->delete($reservationId);
        // Recompact positions
        $this->reservations->compactPositions($bookId);
        if ($wasReady) {
            // Promote next waiting immediately
            $this->handleReturn($bookId);
        }
    }

    /** Expire any ready reservations whose hold_until has passed, and promote next waiting */
    private function expireAndPromote(int $bookId): void
    {
        $now = $this->clock->now();
        $queue = $this->reservations->forBook($bookId);
        foreach ($queue as $res) {
            if ($res['status'] === 'ready') {
                $hold = $res['hold_until'] ? new \DateTime($res['hold_until']) : null;
                if ($hold !== null && $now > $hold) {
                    // Expire this reservation
                    $this->reservations->delete($res['id']);
                    $this->reservations->compactPositions($bookId);
                    // Continue loop to possibly expire subsequent ready entries
                } else {
                    // First ready still valid, stop processing
                    break;
                }
            }
        }
        // After expirations, ensure there is a ready if any waiting left
        $queue = $this->reservations->forBook($bookId);
        foreach ($queue as $res) {
            if ($res['status'] === 'waiting') {
                // Promote first waiting to ready
                $holdUntil = $now->modify('+' . self::HOLD_HOURS . ' hours');
                $this->reservations->updateStatusAndHold($res['id'], 'ready', $holdUntil);
                break;
            }
        }
    }

    /** Expire ready reservations whose hold time has passed without promoting new ones */
    private function expireOnly(int $bookId): void
    {
        $now = $this->clock->now();
        $queue = $this->reservations->forBook($bookId);
        foreach ($queue as $res) {
            if ($res['status'] === 'ready') {
                $hold = $res['hold_until'] ? new \DateTime($res['hold_until']) : null;
                if ($hold !== null && $now > $hold) {
                    $this->reservations->delete($res['id']);
                    $this->reservations->compactPositions($bookId);
                }
            }
        }
    }
}
?>