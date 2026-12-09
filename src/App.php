<?php

declare(strict_types=1);

namespace Bookshelf;

use Bookshelf\Http\Request;
use Bookshelf\Http\Response;
use Bookshelf\Http\HttpError;
use Bookshelf\Repository\BookRepository;
use Bookshelf\Repository\LoanRepository;
use Bookshelf\ReservationService;
use Bookshelf\Repository\MemberRepository;

final class App
{
    private BookRepository $books;
    private MemberRepository $members;
    private LoanRepository $loans;
    private LoanService $service;
    private ReservationService $reservationService;

    public function __construct(private \PDO $pdo, private Clock $clock = new SystemClock())
    {
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        Schema::create($pdo);
        $this->books = new BookRepository($pdo);
        $this->members = new MemberRepository($pdo);
        $this->loans = new LoanRepository($pdo);
        $this->reservationService = new ReservationService(new \Bookshelf\Repository\ReservationRepository($pdo), $this->loans, $this->books, $this->members, $clock);
        $this->service = new LoanService($this->books, $this->members, $this->loans, $clock, $this->reservationService);
    }

    public function handle(Request $r): Response
    {
        try {
            return $this->route($r);
        } catch (HttpError $e) {
            return Response::error($e->status, $e->getMessage());
        }
    }

    private function route(Request $r): Response
    {
        $p = rtrim($r->path, '/') ?: '/';
        return match (true) {
            $r->method === 'GET' && $p === '/books' => new Response(200, $this->books->all()),
            $r->method === 'POST' && $p === '/books' => $this->createBook($r),
            $r->method === 'GET' && (bool) preg_match('#^/books/(\d+)$#', $p, $m) => $this->showBook((int) $m[1]),
            $r->method === 'POST' && $p === '/members' => $this->createMember($r),
            $r->method === 'POST' && $p === '/loans' => $this->createLoan($r),
            $r->method === 'POST' && (bool) preg_match('#^/books/(\d+)/reservations$#', $p, $m) => $this->createReservation((int) $m[1], $r),
            $r->method === 'GET' && (bool) preg_match('#^/books/(\d+)/reservations$#', $p, $m) => $this->listReservations((int) $m[1]),
            $r->method === 'POST' && (bool) preg_match('#^/loans/(\d+)/return$#', $p, $m)
                => new Response(200, $this->service->giveBack((int) $m[1])),
            $r->method === 'GET' && (bool) preg_match('#^/members/(\d+)/loans$#', $p, $m) => $this->memberLoans((int) $m[1]),
            default => Response::error(404, 'not found'),
        };
    }

    /** @return array<string, mixed> */
    private function body(Request $r): array
    {
        if ($r->body === null) {
            throw new HttpError(400, 'a JSON object body is required');
        }
        return $r->body;
    }

    private static function text(array $body, string $field, int $max = 200): string
    {
        $v = $body[$field] ?? null;
        if (!is_string($v) || trim($v) === '') {
            throw new HttpError(400, "$field is required");
        }
        if (mb_strlen($v) > $max) {
            throw new HttpError(400, "$field is too long");
        }
        return trim($v);
    }

    private static function id(array $body, string $field): int
    {
        $v = $body[$field] ?? null;
        if (!is_int($v) || $v < 1) {
            throw new HttpError(400, "$field must be a positive integer");
        }
        return $v;
    }

    private function createBook(Request $r): Response
    {
        $b = $this->body($r);
        $isbn = isset($b['isbn']) && is_string($b['isbn']) ? preg_replace('/[^0-9X]/', '', strtoupper($b['isbn'])) : null;
        $id = $this->books->create(self::text($b, 'title'), self::text($b, 'author'), $isbn ?: null,
            $this->clock->now()->format(DATE_ATOM));
        return new Response(201, $this->books->find($id), ['Location' => "/books/$id"]);
    }

    private function showBook(int $id): Response
    {
        return ($book = $this->books->find($id)) ? new Response(200, $book) : Response::error(404, "no book $id");
    }

    private function createMember(Request $r): Response
    {
        $b = $this->body($r);
        $email = self::text($b, 'email');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new HttpError(400, 'email is not valid');
        }
        if ($this->members->emailTaken($email)) {
            throw new HttpError(409, 'email is already registered');
        }
        $id = $this->members->create(self::text($b, 'name'), $email);
        return new Response(201, $this->members->find($id));
    }

    private function createLoan(Request $r): Response
    {
        $b = $this->body($r);
        return new Response(201, $this->service->lend(self::id($b, 'book_id'), self::id($b, 'member_id')));
    }

    private function memberLoans(int $id): Response
    {
        if ($this->members->find($id) === null) {
            return Response::error(404, "no member $id");
        }
        return new Response(200, $this->loans->forMember($id));
    }

    private function createReservation(int $bookId, Request $r): Response
    {
        $body = $this->body($r);
        $memberId = self::id($body, 'member_id');
        $reservation = $this->reservationService->create($bookId, $memberId);
        return new Response(201, $reservation, ['Location' => "/reservations/{$reservation['id']}"]);
    }

    private function listReservations(int $bookId): Response
    {
        $queue = $this->reservationService->queue($bookId);
        return new Response(200, $queue);
    }

    private function cancelReservation(int $reservationId): Response
    {
        $this->reservationService->cancel($reservationId);
        return new Response(204, null);
    }
}
