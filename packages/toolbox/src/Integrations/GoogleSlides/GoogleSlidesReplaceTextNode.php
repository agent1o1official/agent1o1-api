<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSlides;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Replace Text', 'Replaces every occurrence of some text, such as {{name}} placeholders in a template.', ActionEffect::Write)]
class GoogleSlidesReplaceTextNode extends AbstractGoogleSlidesNode
{
    protected function configFields(): array
    {
        return [
            'presentation_id' => Field::required($this->presentationField()),
            'replacements' => Field::required(Field::keyValue('Replacements', 'Each row replaces the text on the left with the text on the right, e.g. {{name}} → Ada.')),
            'match_case' => Field::boolean('Match upper and lower case', null, true),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $requests = [];

        foreach ((array) $config['replacements'] as $find => $replacement) {
            if ((string) $find === '') {
                continue;
            }

            $requests[] = ['replaceAllText' => [
                'containsText' => ['text' => (string) $find, 'matchCase' => (bool) ($config['match_case'] ?? true)],
                'replaceText' => (string) $replacement,
            ]];
        }

        if ($requests === []) {
            throw new InvalidArgumentException('Google Slides: add at least one text to replace.');
        }

        $response = $this->googleSlidesClient($run, $config)->post($this->presentationPath($config).':batchUpdate', ['requests' => $requests]);

        return [
            'presentation_id' => $response['presentationId'] ?? $config['presentation_id'],
            'occurrences_changed' => array_sum(array_map(
                fn (array $reply): int => (int) ($reply['replaceAllText']['occurrencesChanged'] ?? 0),
                (array) ($response['replies'] ?? []),
            )),
        ];
    }
}
