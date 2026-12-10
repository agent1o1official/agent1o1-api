<?php

namespace Agent1o1\Inference\Tests\Fixtures;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * The submit tool whose schema describes `AnswerAgent`'s structured result.
 */
class SubmitAnswerTool implements Tool
{
    public const string NAME = 'submit_answer';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Submits the answer.';
    }

    public function handle(Request $request): Stringable|string
    {
        return 'Received.';
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'answer' => $schema->string()->description('The answer.')->required(),
        ];
    }
}
