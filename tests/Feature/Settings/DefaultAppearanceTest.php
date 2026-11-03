<?php

test('pages are dark until another appearance is chosen', function () {
    $this->get(route('login'))->assertSee('<html lang="en" class="dark">', escape: false);
});

test('a chosen appearance wins over the default', function () {
    $this->withUnencryptedCookie('appearance', 'light')
        ->get(route('login'))
        ->assertDontSee('<html lang="en" class="dark">', escape: false);
});
