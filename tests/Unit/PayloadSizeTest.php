<?php

use App\Broadcasting\PayloadSize;

dataset('long texts', [
    'ascii' => [str_repeat('Hello world. ', 1000)],
    'hindi' => [str_repeat('नमस्ते दुनिया। ', 600)],
    'emoji' => [str_repeat('🚀✨ launch ', 700)],
    'quotes' => [str_repeat('"quoted" \\path\\ ', 800)],
]);

it('splits text into chunks that join back to it, each within the limit', function (string $text) {
    $chunks = PayloadSize::chunks($text, 500);

    expect($chunks)->not->toHaveCount(1)
        ->and(implode('', $chunks))->toBe($text);

    foreach ($chunks as $chunk) {
        expect(PayloadSize::of($chunk))->toBeLessThanOrEqual(500)
            ->and(mb_check_encoding($chunk, 'UTF-8'))->toBeTrue();
    }
})->with('long texts');

it('cuts text to size with an ellipsis, never splitting a character', function (string $text) {
    $limited = PayloadSize::limit($text, 301);
    $kept = mb_substr($limited, 0, -1);

    expect(PayloadSize::of($limited))->toBeLessThanOrEqual(301)
        ->and($limited)->toEndWith(PayloadSize::ELLIPSIS)
        ->and(mb_check_encoding($limited, 'UTF-8'))->toBeTrue()
        ->and($text)->toStartWith($kept);
})->with('long texts');

it('leaves text that fits untouched', function () {
    expect(PayloadSize::limit('Short and sweet', 100))->toBe('Short and sweet');
});

it('shrinks a payload with one huge nested string to fit, leaving small fields alone', function () {
    $payload = [
        'id' => 'run-1',
        'status' => 'failed',
        'details' => ['note' => 'small', 'error' => str_repeat('स्टैक ट्रेस ', 5000)],
    ];

    $fitted = PayloadSize::fit($payload);

    expect(PayloadSize::ofPayload($fitted))->toBeLessThanOrEqual(PayloadSize::MAX_EVENT_BYTES)
        ->and($fitted['id'])->toBe('run-1')
        ->and($fitted['status'])->toBe('failed')
        ->and($fitted['details']['note'])->toBe('small')
        ->and($fitted['details']['error'])->toEndWith(PayloadSize::ELLIPSIS);
});

it('leaves a payload that fits unchanged', function () {
    $payload = ['id' => 'run-1', 'status' => 'running', 'attempt' => 2, 'tags' => ['a', 'b']];

    expect(PayloadSize::fit($payload))->toBe($payload);
});
