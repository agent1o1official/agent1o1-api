<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Integrations\Google\GoogleChannelIngress;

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
