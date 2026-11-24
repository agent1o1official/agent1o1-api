<?php

use App\Services\Ai\Discovery\CanonicalModelKey;

it('gives the same key to one model as different providers name it', function (string $modelId, string $key) {
    expect(CanonicalModelKey::from($modelId))->toBe($key);
})->with([
    'openrouter vendor prefix and dot' => ['anthropic/claude-haiku-4.5', 'claude-haiku-4-5'],
    'anthropic date stamp' => ['claude-haiku-4-5-20251001', 'claude-haiku-4-5'],
    'dashed date stamp' => ['gpt-4o-2024-08-06', 'gpt-4o'],
    'latest alias' => ['claude-3-5-sonnet-latest', 'claude-3-5-sonnet'],
    'free suffix' => ['meta-llama/llama-3.3-70b-instruct:free', 'llama-3-3-70b-instruct'],
    'ollama tag' => ['llama3.2:latest', 'llama3-2'],
    'vertex version' => ['claude-opus-4-5@20251101', 'claude-opus-4-5'],
    'fireworks account path' => ['accounts/fireworks/models/llama-v3p1-8b-instruct', 'llama-v3p1-8b-instruct'],
    'gemini models prefix' => ['models/gemini-2.5-pro', 'gemini-2-5-pro'],
    'underscores and case' => ['Qwen/Qwen3_235B-A22B', 'qwen3-235b-a22b'],
]);

it('makes a catalog slug the catalog accepts', function (string $key, string $prefix, string $slug) {
    expect(CanonicalModelKey::slug($key, $prefix))->toBe($slug)
        ->and(preg_match('/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/', $slug))->toBe(1);
})->with([
    ['claude-haiku-4-5', '', 'claude-haiku-4-5'],
    ['claude-haiku-4-5', 'or-', 'or-claude-haiku-4-5'],
    ['weird+id--name', '', 'weird-id-name'],
]);
