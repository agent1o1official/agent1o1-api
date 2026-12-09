<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Look Up Phone Number', 'Checks that a number is real and formats it, and optionally tells its line type (mobile, landline, VoIP), carrier and caller name (extra cost).', ActionEffect::Read)]
class TwilioLookupPhoneNumberNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            'phone_number' => Field::required(Field::text('Phone number', 'In international format, or in the country below.', '+14155550199')),
            'country_code' => Field::advanced(Field::text('Country', 'Two-letter country code, for a number written without +.', 'US')),
            'include_line_type' => Field::boolean('Include line type and carrier', 'Mobile, landline or VoIP. Billed per lookup.'),
            'include_caller_name' => Field::boolean('Include caller name', 'The name the number is registered to (US). Billed per lookup.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $number = trim($this->requiredString($config, 'phone_number', 'The phone number'));
        $fields = array_filter([filter_var($config['include_line_type'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'line_type_intelligence' : null, filter_var($config['include_caller_name'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 'caller_name' : null]);
        $country = strtoupper(trim((string) ($config['country_code'] ?? '')));

        if (preg_match('/^[+\d\s().-]{5,25}$/', $number) !== 1) {
            throw new InvalidArgumentException("\"{$number}\" doesn't look like a phone number.");
        }

        $result = (array) $this->twilio($run, $config, 'GET', '/v2/PhoneNumbers/'.rawurlencode(preg_replace('/[\s().-]+/', '', $number)), ['Fields' => $fields === [] ? null : implode(',', $fields), 'CountryCode' => $country !== '' ? $country : null], 'lookups');

        return [
            'phone_number' => $result['phone_number'] ?? null,
            'national_format' => $result['national_format'] ?? null,
            'country_code' => $result['country_code'] ?? null,
            'calling_country_code' => $result['calling_country_code'] ?? null,
            'valid' => $result['valid'] ?? false,
            'validation_errors' => array_values((array) ($result['validation_errors'] ?? [])),
            'line_type' => data_get($result, 'line_type_intelligence.type'),
            'carrier' => data_get($result, 'line_type_intelligence.carrier_name'),
            'caller_name' => data_get($result, 'caller_name.caller_name'),
            'caller_type' => data_get($result, 'caller_name.caller_type'),
        ];
    }
}
