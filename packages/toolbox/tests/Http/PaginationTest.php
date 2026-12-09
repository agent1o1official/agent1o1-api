<?php

use Agent1o1\Toolbox\Http\Pagination\LinkHeaderPagination;
use Agent1o1\Toolbox\Http\Pagination\NextUrlPagination;
use Agent1o1\Toolbox\Http\Pagination\OffsetPagination;
use Agent1o1\Toolbox\Http\Pagination\PageNumberPagination;
use Agent1o1\Toolbox\Http\Pagination\StartingAfterPagination;
use Agent1o1\Toolbox\Tests\Http\Fixtures\ExampleClient;
use Agent1o1\Toolbox\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(TestCase::class);

beforeEach(fn () => Http::preventStrayRequests());

it('skips by offset until a page comes back short', function () {
    Http::fake([
        '*offset=2*' => Http::response(['data' => [['id' => 3]]]),
        '*' => Http::response(['data' => [['id' => 1], ['id' => 2]]]),
    ]);

    $items = ExampleClient::withToken('t')->paginate('/rows', pagination: new OffsetPagination(pageSize: 2));

    expect(array_column($items, 'id'))->toBe([1, 2, 3]);
    Http::assertSentCount(2);
});

it('counts pages until the API says there are no more', function () {
    Http::fake([
        '*page=2*' => Http::response(['items' => [['id' => 2]], 'more' => false]),
        '*' => Http::response(['items' => [['id' => 1]], 'more' => true]),
    ]);

    $items = ExampleClient::withToken('t')->paginate('/rows', pagination: new PageNumberPagination(itemsAt: 'items', hasMoreAt: 'more'));

    expect(array_column($items, 'id'))->toBe([1, 2]);
});

it('follows the next link in the Link header', function () {
    Http::fake([
        'api.example.test/v1/repos?per_page=100' => Http::response([['id' => 1]], 200, ['Link' => '<https://api.example.test/v1/repos?page=2&per_page=100>; rel="next", <https://api.example.test/v1/repos?page=9>; rel="last"']),
        'api.example.test/v1/repos?page=2&per_page=100' => Http::response([['id' => 2]]),
    ]);

    $items = ExampleClient::withToken('t')->paginate('/repos', pagination: new LinkHeaderPagination);

    expect(array_column($items, 'id'))->toBe([1, 2]);
});

it('follows a next URL in the body', function () {
    Http::fake([
        'graph.test/*' => Http::response(['value' => [['id' => 2]]]),
        '*' => Http::response(['value' => [['id' => 1]], '@odata' => ['nextLink' => 'https://graph.test/me/messages?skip=1']]),
    ]);

    $items = ExampleClient::withToken('t')->paginate('/messages', pagination: new NextUrlPagination('@odata.nextLink', itemsAt: 'value'));

    expect(array_column($items, 'id'))->toBe([1, 2]);
});

it('starts after the last id while the API has more', function () {
    Http::fake([
        '*starting_after=ch_2*' => Http::response(['data' => [['id' => 'ch_3']], 'has_more' => false]),
        '*' => Http::response(['data' => [['id' => 'ch_1'], ['id' => 'ch_2']], 'has_more' => true]),
    ]);

    $items = ExampleClient::withToken('t')->paginate('/charges', pagination: new StartingAfterPagination);

    expect(array_column($items, 'id'))->toBe(['ch_1', 'ch_2', 'ch_3']);
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'starting_after=ch_2'));
});

it('fetches lazily, only the pages that are read', function () {
    Http::fake(['*' => Http::response(['data' => [['id' => 1], ['id' => 2]], 'meta' => ['next' => 'again']])]);

    $first = ExampleClient::withToken('t')->lazy('/items')->first();

    expect($first)->toBe(['id' => 1]);
    Http::assertSentCount(1);
});
