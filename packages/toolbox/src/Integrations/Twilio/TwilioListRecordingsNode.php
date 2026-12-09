<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Recordings', 'Lists call recordings, newest first, optionally of one call.', ActionEffect::Read)]
class TwilioListRecordingsNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            'call_sid' => Field::text('Call SID', 'Only recordings of this call.', 'CA...'),
            'created_after' => Field::advanced(Field::datetime('Created after', 'Only recordings made at or after this time.')),
            'limit' => Field::integer('Max results', null, 20, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $recordings = $this->readRecordings($run, $config);

        return ['recordings' => $recordings, 'count' => count($recordings)];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<array<string, mixed>>
     */
    protected function readRecordings(RunContext $run, array $config): array
    {
        $records = $this->listAll($run, $config, '/Recordings.json', 'recordings', [
            'CallSid' => filled($config['call_sid'] ?? null) ? $this->sid($config, 'call_sid', 'Call SID', 'CA') : null,
            'DateCreated>' => filled($config['created_after'] ?? null) ? Carbon::parse((string) $config['created_after'])->utc()->toIso8601String() : null,
        ], $this->limit($config, 20));

        [$account] = $this->account($run, $config);

        return array_map(fn (array $recording): array => [
            'sid' => $recording['sid'] ?? null,
            'call_sid' => $recording['call_sid'] ?? null,
            'status' => $recording['status'] ?? null,
            'duration_seconds' => isset($recording['duration']) ? (int) $recording['duration'] : null,
            'channels' => $recording['channels'] ?? null,
            'source' => $recording['source'] ?? null,
            'price' => isset($recording['price']) ? (float) $recording['price'] : null,
            'media_url' => isset($recording['sid']) ? "https://api.twilio.com/2010-04-01/Accounts/{$account}/Recordings/{$recording['sid']}.mp3" : null,
            'date_created' => $this->date($recording['date_created'] ?? null),
        ], $records);
    }
}
