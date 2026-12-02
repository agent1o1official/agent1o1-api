<?php

namespace App\Http\Requests\Api\Internal\V1\Runs;

use App\Services\Runs\RunShares;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShareRunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * What the run's public link shows and how long it lasts. Every field is
     * optional: a first share takes the defaults (the result and the steps,
     * not the input, never expiring), and a later one changes only what it
     * sends.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'show_input' => ['sometimes', 'boolean'],
            'show_output' => ['sometimes', 'boolean'],
            'show_steps' => ['sometimes', 'boolean'],
            'show_branding' => ['sometimes', 'boolean'],
            'expires_in_days' => ['sometimes', 'nullable', 'integer', Rule::in(RunShares::EXPIRY_DAYS)],
        ];
    }
}
