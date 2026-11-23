<?php

namespace App\Http\Requests\Api\Internal\V1\Assistant;

use App\Http\Requests\Concerns\ValidatesMessageAttachments;
use Illuminate\Foundation\Http\FormRequest;

class SendAssistantMessageRequest extends FormRequest
{
    use ValidatesMessageAttachments;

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
            'content' => ['required', 'string', 'max:'.config('assistant.limits.message_max_chars')],
            // Sent as multipart `attachments[]`: stored as artifacts on the
            // message and handed to the model with it.
            ...$this->attachmentRules(),
        ];
    }
}
