<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSlides;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Presentation', 'Reads a presentation: its title and the text on each slide.', ActionEffect::Read)]
class GoogleSlidesGetPresentationNode extends AbstractGoogleSlidesNode
{
    protected function configFields(): array
    {
        return [
            'presentation_id' => Field::required($this->presentationField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $presentation = $this->googleSlidesClient($run, $config)->get($this->presentationPath($config));

        $slides = [];

        foreach ((array) ($presentation['slides'] ?? []) as $index => $slide) {
            $slides[] = [
                'number' => $index + 1,
                'slide_id' => $slide['objectId'] ?? null,
                'text' => trim($this->textOf((array) ($slide['pageElements'] ?? []))),
            ];
        }

        return [
            'presentation_id' => $presentation['presentationId'] ?? $config['presentation_id'],
            'title' => $presentation['title'] ?? null,
            'slide_count' => count($slides),
            'slides' => $slides,
        ];
    }

    /**
     * The text in a slide's shapes and tables, one line per text box.
     *
     * @param  list<array<string, mixed>>  $elements
     */
    private function textOf(array $elements): string
    {
        $lines = [];

        foreach ($elements as $element) {
            $runs = (array) ($element['shape']['text']['textElements'] ?? []);

            foreach ((array) ($element['table']['tableRows'] ?? []) as $row) {
                foreach ((array) ($row['tableCells'] ?? []) as $cell) {
                    array_push($runs, ...(array) ($cell['text']['textElements'] ?? []));
                }
            }

            $text = trim(implode('', array_map(fn (array $run): string => (string) ($run['textRun']['content'] ?? ''), $runs)));

            if ($text !== '') {
                $lines[] = $text;
            }
        }

        return implode("\n", $lines);
    }
}
