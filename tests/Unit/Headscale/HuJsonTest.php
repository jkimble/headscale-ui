<?php

use App\Services\Headscale\HuJson;

test('it reads comments and trailing commas', function () {
    $decoded = HuJson::decode(<<<'HUJSON'
    {
        // A line comment.
        "groups": {"group:admins": ["alice@",],}, /* A block comment. */
        "hosts": {
            "nas": "10.0.0.1",
        },
    }
    HUJSON);

    expect($decoded)->toBe([
        'groups' => ['group:admins' => ['alice@']],
        'hosts' => ['nas' => '10.0.0.1'],
    ]);
});

test('it leaves text inside strings alone', function () {
    $decoded = HuJson::decode('{"url": "https://example.com/a", "note": "a,]", "quote": "say \"hi\" // not a comment",}');

    expect($decoded)->toBe([
        'url' => 'https://example.com/a',
        'note' => 'a,]',
        'quote' => 'say "hi" // not a comment',
    ]);
});

test('it rejects malformed documents', function (string $source) {
    HuJson::decode($source);
})->with(['broken object' => '{ not valid', 'not an object' => '42'])->throws(JsonException::class);
