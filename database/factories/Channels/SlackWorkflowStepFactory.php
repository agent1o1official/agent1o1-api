<?php

namespace Database\Factories\Channels;

use App\Models\Channels\SlackWorkflowStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlackWorkflowStep>
 */
class SlackWorkflowStepFactory extends Factory
{
    protected $model = SlackWorkflowStep::class;

    /**
     * Pass `workspace_id`, `connection_type` and `connection_id`.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'function_execution_id' => 'Fx'.fake()->unique()->bothify('##########'),
            'callback_id' => 'ask_agent',
            'execution_token' => 'xwfp-'.fake()->bothify('##########'),
        ];
    }
}
