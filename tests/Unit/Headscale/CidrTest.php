<?php

use App\Rules\Cidr;

test('it recognises valid routes', function (string $route) {
    expect(Cidr::isValid($route))->toBeTrue();
})->with(['10.0.0.0/24', '0.0.0.0/0', '::/0', 'fd7a:115c:a1e0::/48', '192.0.2.1/32']);

test('it rejects invalid routes', function (string $route) {
    expect(Cidr::isValid($route))->toBeFalse();
})->with([
    'no prefix' => '10.0.0.0',
    'ipv4 prefix too long' => '10.0.0.0/33',
    'ipv6 prefix too long' => '::/129',
    'not an address' => 'home/24',
    'prefix not a number' => '10.0.0.0/abc',
    'negative prefix' => '10.0.0.0/-1',
]);
