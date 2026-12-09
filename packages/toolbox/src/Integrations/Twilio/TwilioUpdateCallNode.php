<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('End or Redirect Call', 'Hangs up a call, cancels one that hasn\'t been answered, or sends it to new TwiML while it is going.', ActionEffect::Write)]
class TwilioUpdateCallNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            'call_sid' => Field::required(Field::text('Call SID', 'It starts with CA.', 'CA...')),
            'action' => Field::select('Action', ['hangup' => 'Hang up', 'cancel' => 'Cancel (not yet answered)', 'redirect' => 'Redirect to TwiML'], null, 'hangup'),
            'twiml' => Field::textarea('TwiML', 'For "Redirect": starts with <Response>.'),
            'twiml_url' => Field::text('TwiML URL', 'For "Redirect": a URL that returns TwiML (instead of TwiML above).'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $sid = $this->sid($config, 'call_sid', 'Call SID', 'CA');
        $action = (string) ($config['action'] ?? 'hangup');

        $params = match ($action) {
            'hangup' => ['Status' => 'completed'],
            'cancel' => ['Status' => 'canceled'],
            'redirect' => $this->redirect($config),
            default => throw new InvalidArgumentException("\"{$action}\" is not an action. Use hangup, cancel or redirect."),
        };

        return $this->shapeCall((array) $this->twilio($run, $config, 'POST', "/Calls/{$sid}.json", $params));
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, string>
     *
     * @throws InvalidArgumentException
     */
    private function redirect(array $config): array
    {
        $twiml = trim((string) ($config['twiml'] ?? ''));
        $url = trim((string) ($config['twiml_url'] ?? ''));

        if ($twiml !== '') {
            return str_starts_with($twiml, '<Response') ? ['Twiml' => $twiml] : throw new InvalidArgumentException('TwiML must start with <Response>.');
        }

        return preg_match('#^https?://#i', $url) === 1 ? ['Url' => $url] : throw new InvalidArgumentException('Redirecting needs TwiML or a TwiML URL.');
    }
}
