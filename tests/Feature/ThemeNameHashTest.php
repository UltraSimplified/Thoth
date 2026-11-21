<?php

use App\Models\Theme;

it('hashes a name the same whatever its case and surrounding spaces', function () {
    expect(Theme::nameHash(1, ' Money '))->toBe(Theme::nameHash(1, 'money'))
        ->and(Theme::nameHash(1, "new \t  beginnings"))->toBe(Theme::nameHash(1, 'New Beginnings'));
});

it('gives two members different hashes for the same name', function () {
    expect(Theme::nameHash(1, 'money'))->not->toBe(Theme::nameHash(2, 'money'));
});

it('gives different names different hashes', function () {
    expect(Theme::nameHash(1, 'money'))->not->toBe(Theme::nameHash(1, 'work'));
});

it('changes the hash when the app key changes', function () {
    $before = Theme::nameHash(1, 'money');

    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

    expect(Theme::nameHash(1, 'money'))->not->toBe($before);
});

it('is a 64-character hex string that fits the name_hash column', function () {
    expect(Theme::nameHash(1, 'money'))->toMatch('/^[0-9a-f]{64}$/');
});
