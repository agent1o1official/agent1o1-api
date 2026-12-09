<?php

namespace App\Services\Triggers\Push;

/**
 * Push channel notifications for Google Drive.
 */
class GoogleDriveIngress extends GoogleChannelIngress
{
    public function provider(): string
    {
        return 'google_drive';
    }
}
