<?php

namespace App\Http\Requests\Api\Internal\V1\Runs;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Continues a debug run stopped at a breakpoint: `continue` runs to the next
 * breakpoint, `step` stops again before each step that comes next.
 */
class ContinueRunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['continue', 'step'])],
        ];
    }
}
