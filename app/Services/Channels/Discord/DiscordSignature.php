<?php

namespace App\Services\Channels\Discord;

use Illuminate\Http\Request;
use SodiumException;

/**
 * Verifies a request to the Discord interactions endpoint: Discord signs
 * the timestamp and body with the app's Ed25519 key, and refuses to use an
 * endpoint that accepts a forged one.
 */
class DiscordSignature
{
    public function verify(Request $request): bool
    {
        $publicKey = (string) config('channels.discord.public_key');
        $signature = (string) $request->header('X-Signature-Ed25519');
        $timestamp = (string) $request->header('X-Signature-Timestamp');

        if ($publicKey === '' || $signature === '' || $timestamp === '' || ! ctype_xdigit($signature) || ! ctype_xdigit($publicKey)) {
            return false;
        }

        try {
            return sodium_crypto_sign_verify_detached((string) hex2bin($signature), $timestamp.$request->getContent(), (string) hex2bin($publicKey));
        } catch (SodiumException) {
            return false;
        }
    }
}
