<?php

use Agent1o1\Inference\Tests\TestCase;

uses(TestCase::class);

it('reports its version in the about command', function () {
    $this->artisan('about', ['--only' => 'agent1o1'])
        ->expectsOutputToContain('Inference')
        ->assertSuccessful();
});
