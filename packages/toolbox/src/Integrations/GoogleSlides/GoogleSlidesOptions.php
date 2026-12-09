<?php

namespace Agent1o1\Toolbox\Integrations\GoogleSlides;

use Agent1o1\Toolbox\Integrations\Concerns\ListsDriveFiles;
use Agent1o1\Toolbox\Nodes\Options\HttpOptionsSource;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsPage;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsQuery;

/**
 * Google Slides presentations, newest first.
 */
class GoogleSlidesOptions extends HttpOptionsSource
{
    use ListsDriveFiles;

    private const string PRESENTATION_MIME_TYPE = 'application/vnd.google-apps.presentation';

    public function sources(): array
    {
        return ['google_slides.presentations'];
    }

    protected function appName(): string
    {
        return 'Google Slides';
    }

    public function load(string $source, NodeOptionsQuery $query): NodeOptionsPage
    {
        return $this->driveFiles($query, self::PRESENTATION_MIME_TYPE);
    }
}
