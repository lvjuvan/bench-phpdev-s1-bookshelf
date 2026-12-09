<?php
require 'vendor/autoload.php';
use Bookshelf\App;
use Bookshelf\FixedClock;
$pdo = new PDO('sqlite::memory:');
$clock = new FixedClock('2026-12-01 10:00:00');
$app = new App($pdo, $clock);
// create book and members
$res = $app->handle(new \Bookshelf\Http\Request('POST', '/books', [], ['title'=>'Dune','author'=>'Frank']));
$bookId = $res->json()['id'];
$res = $app->handle(new \Bookshelf\Http\Request('POST', '/members', [], ['name'=>'Alice','email'=>'alice@example.com']));
$alice = $res->json()['id'];
$res = $app->handle(new \Bookshelf\Http\Request('POST', '/members', [], ['name'=>'Bob','email'=>'bob@example.com']));
$bob = $res->json()['id'];
// loan to Alice
$res = $app->handle(new \Bookshelf\Http\Request('POST', '/loans', [], ['book_id'=>$bookId,'member_id'=>$alice]));
$loanId = $res->json()['id'];
// Bob reservation
$res = $app->handle(new \Bookshelf\Http\Request('POST', "/books/$bookId/reservations", [], ['member_id'=>$bob]));
print_r($res->json());
// return loan
$app->handle(new \Bookshelf\Http\Request('POST', "/loans/$loanId/return"));
// get queue
$res = $app->handle(new \Bookshelf\Http\Request('GET', "/books/$bookId/reservations"));
print_r($res->json());
?>