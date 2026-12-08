<?php

namespace App\Nodes\Integrations\Resend;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;
use Illuminate\Support\Facades\Http;

#[Node('Add or Update Contact', 'Adds a contact to an audience, or updates them if their email is already there. Safe to run twice.', ActionEffect::External)]
class ResendAddContactNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'audience_id' => Field::required($this->audienceField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'first_name' => Field::text('First name'),
            'last_name' => Field::text('Last name'),
            'unsubscribed' => Field::advanced(Field::select('Subscription', ['unchanged' => 'Leave as it is', 'subscribed' => 'Subscribed', 'unsubscribed' => 'Unsubscribed'], null, 'unchanged')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $audience = $this->pathPart($config, 'audience_id', 'The audience');
        $email = $this->email($config);
        $state = (string) ($config['unsubscribed'] ?? 'unchanged');
        $fields = [
            'first_name' => filled($config['first_name'] ?? null) ? (string) $config['first_name'] : null,
            'last_name' => filled($config['last_name'] ?? null) ? (string) $config['last_name'] : null,
            'unsubscribed' => $state === 'unchanged' ? null : $state === 'unsubscribed',
        ];

        $existing = Http::withToken($this->resolveAccessToken($run, $config))->acceptJson()->timeout(30)->get('https://api.resend.com/audiences/'.$audience.'/contacts/'.rawurlencode($email));

        if ($existing->status() !== 404) {
            $this->assertOk($existing);
            $this->resend($run, $config, 'PATCH', '/audiences/'.$audience.'/contacts/'.rawurlencode($email), $fields);

            return ['id' => $existing->json('id'), 'email' => $email, 'created' => false];
        }

        $created = (array) $this->resend($run, $config, 'POST', '/audiences/'.$audience.'/contacts', ['email' => $email, ...$fields]);

        return ['id' => $created['id'] ?? null, 'email' => $email, 'created' => true];
    }
}
