<?php

namespace App\Http\Requests\Api\Internal\V1\Channels;

use Illuminate\Foundation\Http\FormRequest;

class SlackInstallLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * `return_to`: the app path to land back on once Slack is connected.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'return_to' => ['nullable', 'string', 'max:500', 'regex:#^/(?!/)[^\\\\]*$#'],
        ];
    }
}
