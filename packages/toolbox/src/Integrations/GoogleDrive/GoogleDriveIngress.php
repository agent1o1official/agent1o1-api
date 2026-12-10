<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Integrations\Google\GoogleChannelIngress;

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
