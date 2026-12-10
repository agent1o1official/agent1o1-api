<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Credentials\ConnectorCredential;
use Agent1o1\Toolbox\Integrations\ActiveCampaign\ActiveCampaignClient;
use Agent1o1\Toolbox\Integrations\ConnectorException;
use Agent1o1\Toolbox\Triggers\ProviderWatch;
use Agent1o1\Toolbox\Triggers\Trigger;
use InvalidArgumentException;
use Agent1o1\Toolbox\Triggers\AbstractTokenWatchedSource;

/**
 * ActiveCampaign triggers through its webhooks.
 *
 * One webhook per account and set of events (new contacts, edited contacts, new
 * deals), shared by every trigger that wants those events. ActiveCampaign does
 * not sign webhooks, so the URL carries a random token (kept hashed); a delivery
 * only makes the trigger's own poll look now. A webhook someone deleted is made
 * again by the daily renewal.
 */
class ActiveCampaignSource extends AbstractTokenWatchedSource
{
    /**
     * The webhook events each reader node listens for.
     *
     * @var array<string, list<string>>
     */
    private const array EVENTS = [
        'activecampaign_list_contacts' => ['subscribe'],
        'activecampaign_list_updated_contacts' => ['subscribe', 'update'],
        'activecampaign_list_deals' => ['deal_add'],
    ];

    public function provider(): string
    {
        return 'activecampaign';
    }

    protected function nodeTypes(): array
    {
        return array_keys(self::EVENTS);
    }

    public function watchKeyFor(Trigger $trigger): ?string
    {
        $events = self::EVENTS[$trigger->config['node_type'] ?? ''] ?? null;

        return $events === null ? null : 'events:'.implode(',', $events);
    }

    public function createWatch(ProviderWatch $watch, Trigger $trigger): void
    {
        $this->register($watch);
    }

    /**
     * ActiveCampaign never expires a webhook, but someone may have deleted it: make it again.
     */
    public function renewWatch(ProviderWatch $watch): void
    {
        $credential = $this->credentialOf($watch);
        $response = $this->activeCampaign($credential)->send('GET', '/webhooks/'.$watch->external_id);

        if ($response->status() === 404) {
            $this->register($watch);

            return;
        }

        $this->ok($response);
        $watch->renew_at = now()->addDay();
    }

    public function deleteWatch(ProviderWatch $watch): void
    {
        $credential = $this->credentialOf($watch);
        $response = $this->activeCampaign($credential)->send('DELETE', '/webhooks/'.$watch->external_id);

        if ($response->status() !== 404) {
            $this->ok($response);
        }
    }

    /**
     * Make the webhook for the watch's events, with a fresh token URL.
     */
    private function register(ProviderWatch $watch): void
    {
        $events = explode(',', substr($watch->resource_key, strlen('events:')));

        $this->registerUrl($watch, function (string $url) use ($watch, $events): void {
            $credential = $this->credentialOf($watch);
            $response = $this->ok($this->activeCampaign($credential)->send('POST', '/webhooks', body: ['webhook' => [
                'name' => 'Flows',
                'url' => $url,
                'events' => $events,
                'sources' => ['public', 'system', 'admin', 'api'],
            ]]));

            $watch->external_id = (string) $response->json('webhook.id');
        });

        $watch->expires_at = null;
        $watch->renew_at = now()->addDay();
    }

    /**
     * ActiveCampaign takes the key in a header, on the connected account's
     * own address, checked against ActiveCampaign's domains.
     *
     * @throws ConnectorException when the connection's address is wrong
     */
    private function activeCampaign(ConnectorCredential $credential): ActiveCampaignClient
    {
        $client = ActiveCampaignClient::withToken($this->tokens->accessToken($credential), ['api_url' => (string) ($credential->data['api_url'] ?? '')])->withTimeout(20);

        try {
            $client->url('/');
        } catch (InvalidArgumentException $exception) {
            throw new ConnectorException($exception->getMessage());
        }

        return $client;
    }
}
