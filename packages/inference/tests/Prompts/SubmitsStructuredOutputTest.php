<?php

use Agent1o1\Inference\Exceptions\ModelSubmissionException;
use Agent1o1\Inference\Support\ToolSubmission;
use Agent1o1\Inference\Tests\Fixtures\AnswerAgent;
use Agent1o1\Inference\Tests\Fixtures\SubmitAnswerTool;
use Agent1o1\Inference\Tests\TestCase;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\ToolChoice;

uses(TestCase::class);

it('asks the provider for the result as structured output, with no tools to call', function () {
    AnswerAgent::fake([['answer' => '42']]);

    $response = (new AnswerAgent)->prompt('What is six times seven?');

    expect(ToolSubmission::arguments($response, SubmitAnswerTool::NAME))->toBe(['answer' => '42'])
        ->and(iterator_to_array((new AnswerAgent)->tools()))->toBe([])
        ->and((new AnswerAgent)->toolChoice())->toBeNull();
});

it('forces the submit tool instead for an agent listed in ai.structured_output.forced_tool', function () {
    config(['ai.structured_output.forced_tool' => [AnswerAgent::class]]);
    AnswerAgent::fake([new ToolCall('call_1', SubmitAnswerTool::NAME, ['answer' => '42'])]);

    $response = (new AnswerAgent)->prompt('What is six times seven?');

    expect(ToolSubmission::arguments($response, SubmitAnswerTool::NAME))->toBe(['answer' => '42'])
        ->and((new AnswerAgent)->toolChoice())->toEqual(ToolChoice::tool(SubmitAnswerTool::NAME))
        ->and((new AnswerAgent)->schema(new JsonSchemaTypeFactory))->toBe([]);
});

it('refuses a plain text reply in place of the structured result', function () {
    AnswerAgent::fake(['Forty-two, probably.']);

    $response = (new AnswerAgent)->prompt('What is six times seven?');

    expect(fn () => ToolSubmission::arguments($response, SubmitAnswerTool::NAME))
        ->toThrow(ModelSubmissionException::class, 'did not return a structured result');
});
