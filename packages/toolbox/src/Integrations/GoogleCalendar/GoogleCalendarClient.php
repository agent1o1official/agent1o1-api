<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Integrations\Google\GoogleClient;

/**
 * The Google Calendar API.
 * These requests have always gone without an Accept header.
 */
class GoogleCalendarClient extends GoogleClient
{
    public function name(): string
    {
        return 'Google Calendar';
    }

    protected function baseUrl(): string
    {
        return 'https://www.googleapis.com/calendar/v3';
    }

    /**
     * Only null values are dropped; an empty value is sent.
     */
    protected function encodeQuery(array $query): array
    {
        return array_filter($query, fn (mixed $value): bool => $value !== null);
    }

    protected function acceptsJson(): bool
    {
        return false;
    }
}
