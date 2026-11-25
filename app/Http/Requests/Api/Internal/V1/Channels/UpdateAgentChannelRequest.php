<?php

namespace App\Http\Requests\Api\Internal\V1\Channels;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAgentChannelRequest extends FormRequest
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
            'enabled' => ['required', 'boolean'],
        ];
    }
}
