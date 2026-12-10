<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Integrations\GoogleForms\GoogleFormsClient;
use Agent1o1\Toolbox\Triggers\ProviderWatch;
use Agent1o1\Toolbox\Triggers\Trigger;
use Illuminate\Support\Carbon;
use Agent1o1\Toolbox\Triggers\AbstractWatchedSource;

/**
 * "New response" in Google Forms through the Forms watch API and a Google
 * Pub/Sub topic.
 *
 * One watch per form and account, shared by every trigger on that form. Forms
 * only says "there is a new response", so the trigger's own poll fetches it.
 * A watch lasts seven days; it is renewed daily.
 *
 * Setup outside the app: a Pub/Sub topic that
 * forms-notifications@system.gserviceaccount.com may publish to, and a push
 * subscription on it calling /api/hooks/apps/google_forms?token={token}.
 */
class GoogleFormsSource extends AbstractWatchedSource
{
    public function provider(): string
    {
        return 'google_forms';
    }

    protected function nodeTypes(): array
    {
        return ['google_forms_list_responses'];
    }

    protected function isConfigured(): bool
    {
        return filled(config('triggers.push.google_forms.topic')) && filled(config('triggers.push.google_forms.verification_token'));
    }

    /**
     * Only a trigger that names a form: one whose form is filled in at run
     * time has nothing to watch, and just keeps polling.
     */
    public function supports(Trigger $trigger): bool
    {
        return parent::supports($trigger) && $this->watchKeyFor($trigger) !== null;
    }

    public function watchKeyFor(Trigger $trigger): ?string
    {
        $id = $this->nodeConfig($trigger)['form_id'] ?? null;

        return is_string($id) && $id !== '' && ! str_contains($id, '{{') ? 'form:'.$id : null;
    }

    public function createWatch(ProviderWatch $watch, Trigger $trigger): void
    {
        $formId = $this->formIdOf($watch);

        $body = $this->ok($this->forms($watch)->send('POST', '/forms/'.rawurlencode($formId).'/watches', body: [
            'watch' => [
                'target' => ['topic' => ['topicName' => config('triggers.push.google_forms.topic')]],
                'eventType' => 'RESPONSES',
            ],
        ]))->json();

        $watch->external_id = (string) $body['id'];
        $watch->meta = [...(array) $watch->meta, 'form_id' => $formId];

        $this->schedule($watch, $body);
    }

    /**
     * A watch is extended in place, for another seven days.
     */
    public function renewWatch(ProviderWatch $watch): void
    {
        $body = $this->ok($this->forms($watch)->send('POST', $this->watchPath($watch).':renew', body: []))->json();

        $this->schedule($watch, $body);
    }

    public function deleteWatch(ProviderWatch $watch): void
    {
        $this->ok($this->forms($watch)->send('DELETE', $this->watchPath($watch)));
    }

    /**
     * Pub/Sub messages name the form.
     */
    public function routingKeyFor(Trigger $trigger, ?ProviderWatch $watch = null): ?string
    {
        $id = $watch?->meta['form_id'] ?? null;

        return is_string($id) && $id !== '' ? $id : null;
    }

    private function formIdOf(ProviderWatch $watch): string
    {
        return substr($watch->resource_key, strlen('form:'));
    }

    private function forms(ProviderWatch $watch): GoogleFormsClient
    {
        return GoogleFormsClient::withToken($this->tokens->accessToken($this->credentialOf($watch)))->withTimeout(20);
    }

    private function watchPath(ProviderWatch $watch): string
    {
        return '/forms/'.rawurlencode((string) ($watch->meta['form_id'] ?? $this->formIdOf($watch))).'/watches/'.rawurlencode((string) $watch->external_id);
    }

    /**
     * @param  array<string, mixed>  $body  Forms' answer: `expireTime` is when the watch stops
     */
    private function schedule(ProviderWatch $watch, array $body): void
    {
        $expires = isset($body['expireTime']) ? Carbon::parse((string) $body['expireTime']) : now()->addDays(7);

        $watch->expires_at = $expires;
        $watch->renew_at = min(now()->addDay(), $expires->copy()->subHours(12));
    }
}
