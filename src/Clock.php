<?php

declare(strict_types=1);

namespace Bookshelf;

interface Clock
{
    public function now(): \DateTime;
}
