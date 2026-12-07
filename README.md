# Bookshelf

JSON API for lending books from the office library. PHP 8.3+, SQLite, no framework.

    php -S 127.0.0.1:8080 -t public      # BOOKSHELF_DB=var/bookshelf.sqlite by default

| Method | Path | Body / notes |
|---|---|---|
| GET | `/books` | every book, by title, with `available` |
| POST | `/books` | `{"title", "author", "isbn"?}` → 201 |
| GET | `/books/{id}` | one book |
| POST | `/members` | `{"name", "email"}` → 201 |
| POST | `/loans` | `{"book_id", "member_id"}` → 201; 409 if the book is out |
| POST | `/loans/{id}/return` | → 200 with the fee, if any |
| GET | `/members/{id}/loans` | the member's loans, newest first |

Loans run for 14 days. Returning late costs 5 SEK per started day after the due
date, at most 100 SEK per loan. Errors: `{"error": "..."}` with a 4xx status.

In code: `(new App($pdo, $clock))->handle(new Request($method, $path, $query, $body))`.
`FixedClock` makes time controllable in tests.

    composer install && vendor/bin/phpunit
