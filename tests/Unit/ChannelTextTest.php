<?php

use App\Services\Channels\ChannelText;

it('leaves a text that fits untouched', function () {
    expect(ChannelText::cap('Hello there', 100))->toBe('Hello there');
});

it('keeps a Chinese text whole when it fits the channel\'s limit', function () {
    $text = str_repeat('中', 3000);

    expect(ChannelText::cap($text, 4096))->toBe($text);
});

it('cuts a text that is too long and says so, within the limit', function () {
    $capped = ChannelText::cap(str_repeat('a', 50), 20);

    expect($capped)->toBe(str_repeat('a', 17).'...')
        ->and(mb_strlen($capped))->toBe(20);
});

it('counts an emoji as the two units a channel counts it as', function () {
    $capped = ChannelText::cap(str_repeat('😀', 20), 21);

    expect($capped)->toBe(str_repeat('😀', 9).'...');
});
