<?php

namespace App\Nodes\Integrations\Resend;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;
use Illuminate\Support\Facades\Http;

#[Node('Get Contact', 'Reads a contact by email or id. Says whether they exist.', ActionEffect::Read)]
class ResendGetContactNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'audience_id' => Field::required($this->audienceField()),
            'contact' => Field::required(Field::text('Contact', 'Their email address or Resend id.', 'ada@example.com')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $response = Http::withToken($this->resolveAccessToken($run, $config))->acceptJson()->timeout(30)->get('https://api.resend.com/audiences/'.$this->pathPart($config, 'audience_id', 'The audience').'/contacts/'.$this->pathPart($config, 'contact', 'The contact'));

        if ($response->status() === 404) {
            return ['found' => false, 'contact' => trim((string) $config['contact'])];
        }

        $this->assertOk($response);

        return [...$this->shapeContact((array) $response->json()), 'found' => true];
    }
}
