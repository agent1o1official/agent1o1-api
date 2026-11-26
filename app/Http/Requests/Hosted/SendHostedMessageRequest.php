<?php

namespace App\Http\Requests\Hosted;

use App\Http\Requests\Concerns\ValidatesMessageAttachments;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A visitor's message on an agent's public page: text, files, or both.
 * Files are held to the page limits (`channels.hosted.attachments`), which
 * are tighter than the app's own. Whether the page takes files at all is
 * the controller's call, as it needs the page.
 */
class SendHostedMessageRequest extends FormRequest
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
            'message' => ['nullable', 'required_without:attachments', 'string', 'max:'.(int) config('channels.hosted.max_message_chars')],
            ...$this->attachmentRules(
                maxFiles: (int) config('channels.hosted.attachments.max_files'),
                maxKilobytes: (int) config('channels.hosted.attachments.max_kilobytes'),
            ),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required_without' => 'Type a message or attach a file.',
            'attachments.max' => 'Attach at most :max files to one message.',
            'attachments.*.max' => 'Each file can be at most '.intdiv((int) config('channels.hosted.attachments.max_kilobytes'), 1024).' MB.',
        ];
    }

    public function text(): string
    {
        return trim((string) $this->validated('message'));
    }
}
