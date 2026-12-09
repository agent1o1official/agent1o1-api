<?php

use Agent1o1\Toolbox\Http\Events\ApiCallFinished;
use Agent1o1\Toolbox\Integrations\Slack\SlackClient;
use App\Integrations\Observability\ProviderCallsCard;
use App\Integrations\Observability\ProviderCallsRecorder;
use Laravel\Pulse\Facades\Pulse;
use Livewire\Livewire;

beforeEach(function () {
    Pulse::startRecording();

    $this->recorder = new ProviderCallsRecorder;
});

function providerCall(string $client, ?int $status, float $milliseconds, bool $failed = false): ApiCallFinished
{
    return new ApiCallFinished($client, SlackClient::class, 'GET', 'slack.com', $status, $failed, $milliseconds);
}

it('shows each provider\'s calls, time, failures, rate limits and calls that got no answer', function () {
    $this->recorder->record(providerCall('Slack', 200, 100));
    $this->recorder->record(providerCall('Slack', 200, 300));
    $this->recorder->record(providerCall('Slack', 429, 200, failed: true));
    $this->recorder->record(providerCall('Slack', null, 400, failed: true));
    Pulse::ingest();

    Livewire::withoutLazyLoading()->test(ProviderCallsCard::class)
        ->assertSeeInOrder(['Slack', '4', '250 ms', '400 ms', '2', '1', '1']);
});
