<?php

namespace Agent1o1\Inference\Support;

use Agent1o1\Inference\Usage\ResponseUsage;
use Laravel\Ai\Contracts\Agent;

/**
 * Prompts an agent once and measures the call: the one way a one-shot
 * feature (a judge, a drafter, a classifier) calls a model, so every one of
 * them records usage the same way.
 */
final class TimedPrompt
{
    /**
     * @param  array<int, mixed>  $attachments
     * @param  string|array<string, string|null>|null  $provider
     */
    public static function run(Agent $agent, string $prompt, array $attachments = [], string|array|null $provider = null, ?string $model = null, ?int $timeout = null): PromptResult
    {
        $startedAt = now();

        $response = $agent->prompt($prompt, $attachments, provider: $provider, model: $model, timeout: $timeout);

        return new PromptResult($response, ResponseUsage::from($response, $startedAt));
    }
}
