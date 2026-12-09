<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;
use RuntimeException;

#[Node('Check Verification Code', 'Checks the code a person typed. `valid` is true only when it is right (and not expired).', ActionEffect::External)]
class TwilioCheckVerificationNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            'service_sid' => Field::required(Field::dynamic('Verify service', 'twilio.verify_services', 'The Verify service to use. Create one in the Twilio Console under Verify > Services.', 'VA...')),
            'to' => Field::required(Field::text('To', 'The same number or address the code was sent to.', '+14155550199')),
            'code' => Field::required(Field::text('Code', 'What the person typed (4 to 10 digits).', '123456')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $service = $this->sid($config, 'service_sid', 'Verify service SID', 'VA');
        $code = trim($this->requiredString($config, 'code', 'The code'));
        $to = str_contains((string) ($config['to'] ?? ''), '@') ? $this->verifyTarget($config, 'email') : $this->phone($config['to'] ?? null, 'To');

        if (preg_match('/^\d{4,10}$/', $code) !== 1) {
            throw new InvalidArgumentException('A verification code is 4 to 10 digits.');
        }

        try {
            $check = (array) $this->twilio($run, $config, 'POST', "/v2/Services/{$service}/VerificationCheck", ['To' => $to, 'Code' => $code], 'verify');
        } catch (RuntimeException $exception) {
            // Twilio has no verification to check once it expired, was approved, or never was started.
            if (str_contains($exception->getMessage(), '20404')) {
                return ['valid' => false, 'status' => 'not_found', 'to' => $to, 'service_sid' => $service];
            }

            throw $exception;
        }

        return ['valid' => ($check['status'] ?? null) === 'approved', 'status' => $check['status'] ?? null, 'to' => $check['to'] ?? $to, 'service_sid' => $service];
    }
}
