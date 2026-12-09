<?php

namespace App\Services\Triggers\Push;

/**
 * Push channel notifications for Google Calendar.
 */
class GoogleCalendarIngress extends GoogleChannelIngress
{
    public function provider(): string
    {
        return 'google_calendar';
    }
}
