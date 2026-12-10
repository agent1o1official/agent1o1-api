<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Http\ApiClient;
use Agent1o1\Toolbox\Integrations\GoogleDrive\GoogleDriveClient;
use Agent1o1\Toolbox\Triggers\ProviderWatch;
use Agent1o1\Toolbox\Triggers\Trigger;
use Agent1o1\Toolbox\Integrations\Google\GoogleChannelSource;

/**
 * "New file" in Google Drive through the account's change feed. One channel
 * per account, shared by every Drive trigger on it; each trigger's own poll
 * applies its search.
 */
class GoogleDriveSource extends GoogleChannelSource
{
    public function provider(): string
    {
        return 'google_drive';
    }

    protected function nodeTypes(): array
    {
        return ['google_drive_list_files', 'google_drive_list_updated_files', 'google_drive_list_trashed_files'];
    }

    protected function client(string $token): ApiClient
    {
        return GoogleDriveClient::withToken($token);
    }

    public function watchKeyFor(Trigger $trigger): ?string
    {
        return 'changes';
    }

    protected function openChannel(ApiClient $client, ProviderWatch $watch, array $channel): array
    {
        $pageToken = $this->ok($client->send('GET', '/changes/startPageToken'))->json('startPageToken');

        return $this->ok($client->send('POST', '/changes/watch', ['pageToken' => (string) $pageToken], $channel))->json();
    }
}
