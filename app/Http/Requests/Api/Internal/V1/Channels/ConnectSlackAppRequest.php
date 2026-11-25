<?php

namespace App\Http\Requests\Api\Internal\V1\Channels;

use Illuminate\Foundation\Http\FormRequest;

class ConnectSlackAppRequest extends FormRequest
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
            'bot_token' => ['required', 'string', 'starts_with:xoxb-', 'max:255'],
            'signing_secret' => ['required', 'string', 'regex:/^[a-f0-9]{32}$/i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bot_token.starts_with' => 'Use the Bot User OAuth Token: it starts with xoxb-.',
            'signing_secret.regex' => 'That isn\'t a signing secret. Copy it from Basic Information → App Credentials.',
        ];
    }
}
