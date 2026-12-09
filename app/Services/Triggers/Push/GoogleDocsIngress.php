<?php

namespace App\Services\Triggers\Push;

/**
 * Push channel notifications for Google Docs.
 */
class GoogleDocsIngress extends GoogleChannelIngress
{
    public function provider(): string
    {
        return 'google_docs';
    }
}
