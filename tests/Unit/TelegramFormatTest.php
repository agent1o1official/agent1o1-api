<?php

use App\Services\Channels\Telegram\TelegramFormat;

it('turns an agent\'s Markdown into Telegram HTML', function () {
    $markdown = "# Q3\n**Revenue** is *up*, ~~down~~ [docs](https://example.test/a_b)\n- one\n> quoted";

    expect(TelegramFormat::html($markdown))->toBe(
        "<b>Q3</b>\n<b>Revenue</b> is <i>up</i>, <s>down</s> <a href=\"https://example.test/a_b\">docs</a>\n• one\n<blockquote>quoted</blockquote>",
    );
});

it('escapes everything the agent wrote, so none of it becomes markup', function () {
    expect(TelegramFormat::html('<b>hi</b> & <script>'))->toBe('&lt;b&gt;hi&lt;/b&gt; &amp; &lt;script&gt;');
});

it('leaves code as written, escaped, without formatting inside it', function () {
    expect(TelegramFormat::html("Run `a **b** <c>`:\n```php\necho '<hi>';\n```"))
        ->toBe("Run <code>a **b** &lt;c&gt;</code>:\n<pre><code class=\"language-php\">echo '&lt;hi&gt;';</code></pre>");
});

it('leaves underscores in names and lone asterisks alone', function () {
    expect(TelegramFormat::html('snake_case_name and 2 * 3 * 4'))->toBe('snake_case_name and 2 * 3 * 4');
});
