<?php

declare(strict_types=1);

namespace Bookshelf;

/** A clock for tests: returns a copy of the set time, which tests can move. */
final class FixedClock implements Clock
{
    private \DateTime $now;

    public function __construct(string $time = '2026-12-01 10:00:00')
    {
        $this->now = new \DateTime($time, new \DateTimeZone('Europe/Stockholm'));
    }

    public function now(): \DateTime
    {
        return clone $this->now;
    }

    public function set(string $time): void
    {
        $this->now = new \DateTime($time, new \DateTimeZone('Europe/Stockholm'));
    }

    public function advance(string $modifier): void
    {
        $this->now->modify($modifier);
    }
}
