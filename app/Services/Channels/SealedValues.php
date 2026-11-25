<?php

namespace App\Services\Channels;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Button values a channel hands back on a click. The channel signs the
 * request, not what the button says, so the value is encrypted: whatever
 * it names (an answer, an agent to pick) is what we put there.
 */
class SealedValues
{
    /**
     * @param  array<string, string>  $value
     */
    public function seal(array $value): string
    {
        return Crypt::encryptString((string) json_encode($value));
    }

    /**
     * @return array<string, string>|null null for a value we didn't seal
     */
    public function open(string $sealed): ?array
    {
        try {
            $value = json_decode(Crypt::decryptString($sealed), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($value) ? array_map('strval', $value) : null;
    }
}
