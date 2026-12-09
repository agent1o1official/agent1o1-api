<?php

namespace App\Services\Triggers\Push;

/**
 * Push channel notifications for Google Sheets.
 */
class GoogleSheetsIngress extends GoogleChannelIngress
{
    public function provider(): string
    {
        return 'google_sheets';
    }
}
