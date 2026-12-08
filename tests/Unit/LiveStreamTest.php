<?php

use App\Ai\Support\LiveEvents;

it('keeps a short text in one piece', function () {
    expect(LiveEvents::chunks('Hello there'))->toBe(['Hello there'])
        ->and(LiveEvents::chunks(''))->toBe([]);
});

it('splits a long text into pieces that each fit the broadcast limit, losing nothing', function (string $character) {
    $text = str_repeat($character, 9000);

    $chunks = LiveEvents::chunks($text);

    expect($chunks)->not->toHaveCount(1)
        ->and(implode('', $chunks))->toBe($text);

    foreach ($chunks as $chunk) {
        expect(strlen((string) json_encode($chunk)))->toBeLessThanOrEqual(LiveEvents::MAX_TEXT_BYTES + 2);
    }
})->with(['ascii' => 'a', 'hindi' => 'न', 'emoji' => '😀', 'quote' => '"']);
