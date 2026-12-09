<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSlides;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Presentation', 'Creates a new presentation.', ActionEffect::Write)]
class GoogleSlidesCreatePresentationNode extends AbstractGoogleSlidesNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('Title', null, 'Quarterly review')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $presentation = $this->googleSlidesClient($run, $config)->post('/presentations', ['title' => $config['title']]);

        return [
            'presentation_id' => $presentation['presentationId'] ?? null,
            'title' => $presentation['title'] ?? $config['title'],
            'url' => isset($presentation['presentationId']) ? 'https://docs.google.com/presentation/d/'.$presentation['presentationId'].'/edit' : null,
        ];
    }
}
