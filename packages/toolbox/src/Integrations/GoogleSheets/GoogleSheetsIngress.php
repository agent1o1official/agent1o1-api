<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSheets;

use Agent1o1\Toolbox\Integrations\Google\GoogleChannelIngress;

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
