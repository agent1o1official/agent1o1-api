<?php

namespace Agent1o1\Inference\Support;

use Laravel\Ai\Responses\AgentResponse;

/**
 * What one prompt returned (`TimedPrompt`): the SDK's response and its
 * usage, already measured the way every feature records and bills it
 * (`ResponseUsage::from()`).
 */
final readonly class PromptResult
{
    /**
     * @param  array<string, mixed>  $usage
     */
    public function __construct(
        public AgentResponse $response,
        public array $usage,
    ) {}

    /**
     * The structured result the agent submitted through `$toolName`: see
     * `ToolSubmission`.
     *
     * @return array<string, mixed>
     */
    public function submission(string $toolName): array
    {
        return ToolSubmission::arguments($this->response, $toolName);
    }

    public function text(): string
    {
        return (string) $this->response->text;
    }
}
