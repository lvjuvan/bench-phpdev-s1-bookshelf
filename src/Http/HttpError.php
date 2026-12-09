<?php

declare(strict_types=1);

namespace Bookshelf\Http;

class HttpError extends \Exception
{
    public function __construct(public int $status, string $message = '')
    {
        parent::__construct($message);
    }
}
