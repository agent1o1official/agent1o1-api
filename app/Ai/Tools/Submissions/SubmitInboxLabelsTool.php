<?php

namespace App\Ai\Tools\Submissions;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * How `InboxClassifierAgent` hands back its result (see `SubmitsStructuredOutput`).
 */
class SubmitInboxLabelsTool implements Tool
{
    public const NAME = 'submit_inbox_labels';

    public function name(): string
    {
        return self::NAME;
    }

    public function description(): Stringable|string
    {
        return 'Submits the labels for the email and whether it needs a reply.';
    }

    public function handle(Request $request): Stringable|string
    {
        return 'Received.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'labels' => $schema->array()->items($schema->object(fn (JsonSchema $schema): array => [
                'name' => $schema->string()->required(),
                'confidence' => $schema->number()->required(),
            ]))->required(),
            'needs_reply' => $schema->boolean()->required(),
        ];
    }
}
