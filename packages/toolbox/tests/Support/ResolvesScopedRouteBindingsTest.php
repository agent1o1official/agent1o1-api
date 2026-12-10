<?php

use Agent1o1\Toolbox\Tests\Support\Fixtures\Page;
use Agent1o1\Toolbox\Tests\Support\Fixtures\Site;
use Agent1o1\Toolbox\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

uses(TestCase::class);

beforeEach(function () {
    Schema::create('sites', function (Blueprint $table) {
        $table->id();
    });

    Schema::create('pages', function (Blueprint $table) {
        $table->id();
        $table->foreignId('site_id');
    });
});

it('finds a child through the relation the model names for its route parameter', function () {
    $site = Site::query()->create();
    $page = Page::query()->create(['site_id' => $site->id]);
    $otherPage = Page::query()->create(['site_id' => Site::query()->create()->id]);

    expect($site->resolveChildRouteBinding('page', $page->id, null)?->is($page))->toBeTrue()
        ->and($site->resolveChildRouteBinding('page', $otherPage->id, null))->toBeNull();
});

it('falls back to Laravel\'s relation name for a parameter it does not list', function () {
    $site = Site::query()->create();
    $draft = Page::query()->create(['site_id' => $site->id]);

    expect($site->resolveChildRouteBinding('draft', $draft->id, null)?->is($draft))->toBeTrue();
});
