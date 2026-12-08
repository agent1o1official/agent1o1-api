<?php

namespace App\Http\Requests\Api\Internal\V1\Broadcasting;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Asks a live stream for what was sent after `after_seq`, the last `seq` the
 * subscriber saw (0, the default, for everything still kept). Shared by the
 * catch-up endpoints of every stream: see `StreamReplay`.
 */
class StreamCatchUpRequest extends FormRequest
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
            'after_seq' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function afterSeq(): int
    {
        return (int) $this->validated('after_seq', 0);
    }
}
