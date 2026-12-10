<?php

namespace Agent1o1\Toolbox\Integrations\GoogleCalendar;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Integrations\GoogleCalendar\GoogleCalendarClient;
use Agent1o1\Toolbox\Triggers\ProviderWatch;
use Agent1o1\Toolbox\Triggers\Trigger;
use Agent1o1\Toolbox\Integrations\Google\GoogleChannelSource;

/**
 * Events in a Google Calendar through a channel on the calendar, shared by
 * every Calendar trigger on it.
 */
class GoogleCalendarSource extends GoogleChannelSource
{
    public function provider(): string
    {
        return 'google_calendar';
    }

    protected function nodeTypes(): array
    {
        return ['google_calendar_list_events', 'google_calendar_list_updated_events', 'google_calendar_list_cancelled_events', 'google_calendar_list_upcoming_events'];
    }

    protected function client(string $token): ApiClient
    {
        return GoogleCalendarClient::withToken($token);
    }

    public function watchKeyFor(Trigger $trigger): ?string
    {
        return 'calendar:'.$this->calendarId($trigger);
    }

    protected function openChannel(ApiClient $client, ProviderWatch $watch, array $channel): array
    {
        $calendar = str_starts_with($watch->resource_key, 'calendar:') ? substr($watch->resource_key, 9) : 'primary';

        return $this->ok($client->send('POST', '/calendars/'.rawurlencode($calendar).'/events/watch', body: $channel))->json();
    }

    private function calendarId(Trigger $trigger): string
    {
        $id = $this->nodeConfig($trigger)['calendar_id'] ?? null;

        return is_string($id) && $id !== '' ? $id : 'primary';
    }
}
