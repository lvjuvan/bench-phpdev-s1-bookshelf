<?php

declare(strict_types=1);

namespace Bookshelf;

final class SystemClock implements Clock
{
    public function now(): \DateTime
    {
        return new \DateTime('now', new \DateTimeZone('Europe/Stockholm'));
    }
}
