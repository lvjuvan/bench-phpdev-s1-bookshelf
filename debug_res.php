<?php
require 'vendor/autoload.php';
use Bookshelf\App;
use Bookshelf\FixedClock;
$pdo = new PDO('sqlite::memory:');
$clock = new FixedClock('2026-12-01 10:00:00');
$app = new App($pdo, $clock);
// create book
$res = $app->handle(new \Bookshelf\Http\Request('POST', '/books', [], ['title'=>'Dune','author'=>'Frank']));
$book = $res->json()['id'];
// members
$res = $app->handle(new \Bookshelf\Http\Request('POST', '/members', [], ['name'=>'Alice','email'=>'alice@example.com']));
$alice = $res->json()['id'];
$res = $app->handle(new \Bookshelf\Http\Request('POST', '/members', [], ['name'=>'Bob','email'=>'bob@example.com']));
$bob = $res->json()['id'];
// loan to Alice
$res = $app->handle(new \Bookshelf\Http\Request('POST', '/loans', [], ['book_id'=>$book,'member_id'=>$alice]));
$loan = $res->json()['id'];
// Bob reservation
$res = $app->handle(new \Bookshelf\Http\Request('POST', "/books/$book/reservations", [], ['member_id'=>$bob]));
print "Reservation created: ".json_encode($res->json())."\n";
// queue before return
$q = $app->handle(new \Bookshelf\Http\Request('GET', "/books/$book/reservations"));
print "Queue before return: ".json_encode($q->json())."\n";
// return loan
$app->handle(new \Bookshelf\Http\Request('POST', "/loans/$loan/return"));
// queue after return
$q2 = $app->handle(new \Bookshelf\Http\Request('GET', "/books/$book/reservations"));
print "Queue after return: ".json_encode($q2->json())."\n";
?>