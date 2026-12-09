<?php

namespace App\Nodes\Integrations\GoogleSlides;

use Agent1o1\Toolbox\Nodes\Attributes\Integration;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\ChecksConnectorCredential;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\GoogleSlides\GoogleSlidesClient;
use App\Nodes\Integrations\Concerns\ChecksGoogleCredential;
use App\Nodes\Integrations\Concerns\ResolvesConnectorCredential;

/**
 * Shared request handling for the Google Slides node family.
 */
#[Integration(key: 'google_slides', name: 'Google Slides')]
abstract class AbstractGoogleSlidesNode implements ChecksConnectorCredential, DeclaresEffect, NodeContract
{
    use ChecksGoogleCredential;
    use DescribedByAttributes;
    use ResolvesConnectorCredential;

    /**
     * The GoogleSlides client, logged in as the step's account.
     *
     * @param  array<string, mixed>  $config
     */
    protected function googleSlidesClient(RunContext $run, array $config): GoogleSlidesClient
    {
        return GoogleSlidesClient::for($this->resolveApiCredentials($run, $config));
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentationField(): array
    {
        return Field::dynamic('Presentation', 'google_slides.presentations', 'Pick a presentation, or enter its ID from the URL.', '1AbCdEfGhIjKlMnOp');
    }

    /**
     * `/presentations/{id}`, with the ID URL-encoded.
     *
     * @param  array<string, mixed>  $config
     */
    protected function presentationPath(array $config): string
    {
        return '/presentations/'.rawurlencode((string) $config['presentation_id']);
    }
}
