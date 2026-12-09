<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSlides;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Str;

#[Node('Add Slide', 'Adds a slide at the end, with a title and body text.', ActionEffect::Write)]
class GoogleSlidesAddSlideNode extends AbstractGoogleSlidesNode
{
    /**
     * Layouts that have a title and a body to fill in.
     */
    private const array LAYOUTS = [
        'TITLE_AND_BODY' => 'Title and body',
        'TITLE' => 'Title slide',
        'SECTION_HEADER' => 'Section header',
        'TITLE_ONLY' => 'Title only',
        'BLANK' => 'Blank',
    ];

    protected function configFields(): array
    {
        return [
            'presentation_id' => Field::required($this->presentationField()),
            'layout' => Field::select('Layout', self::LAYOUTS, null, 'TITLE_AND_BODY'),
            'title' => Field::text('Title', 'Ignored by the blank layout.'),
            'body' => Field::textarea('Body', 'Used by the "Title and body" layout.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $layout = array_key_exists((string) ($config['layout'] ?? ''), self::LAYOUTS) ? (string) $config['layout'] : 'TITLE_AND_BODY';
        $slideId = 'slide_'.Str::lower(Str::random(10));
        $titleId = 'title_'.Str::lower(Str::random(10));
        $bodyId = 'body_'.Str::lower(Str::random(10));

        $title = trim((string) ($config['title'] ?? ''));
        $body = trim((string) ($config['body'] ?? ''));

        // Each placeholder the layout has, with the ID the text is put into.
        $placeholders = match ($layout) {
            'TITLE_AND_BODY' => [['TITLE', $titleId, $title], ['BODY', $bodyId, $body]],
            'TITLE' => [['CENTERED_TITLE', $titleId, $title]],
            'SECTION_HEADER', 'TITLE_ONLY' => [['TITLE', $titleId, $title]],
            default => [],
        };

        $requests = [['createSlide' => [
            'objectId' => $slideId,
            'slideLayoutReference' => ['predefinedLayout' => $layout],
            'placeholderIdMappings' => array_map(fn (array $placeholder): array => [
                'layoutPlaceholder' => ['type' => $placeholder[0], 'index' => 0],
                'objectId' => $placeholder[1],
            ], $placeholders),
        ]]];

        foreach ($placeholders as [, $objectId, $text]) {
            if ($text !== '') {
                $requests[] = ['insertText' => ['objectId' => $objectId, 'text' => $text]];
            }
        }

        if ($placeholders === []) {
            unset($requests[0]['createSlide']['placeholderIdMappings']);
        }

        $this->googleSlidesClient($run, $config)->post($this->presentationPath($config).':batchUpdate', ['requests' => $requests]);

        return ['presentation_id' => $config['presentation_id'], 'slide_id' => $slideId];
    }
}
