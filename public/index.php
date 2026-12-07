<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$db = getenv('BOOKSHELF_DB') ?: __DIR__ . '/../var/bookshelf.sqlite';
@mkdir(dirname($db), 0775, true);
(new Bookshelf\App(new PDO('sqlite:' . $db)))->handle(Bookshelf\Http\Request::fromGlobals())->send();
