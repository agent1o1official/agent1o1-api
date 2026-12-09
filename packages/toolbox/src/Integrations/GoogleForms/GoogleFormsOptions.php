<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Integrations\Concerns\ListsDriveFiles;
use Agent1o1\Toolbox\Nodes\Options\HttpOptionsSource;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsPage;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsQuery;

/**
 * Google Forms, newest first. Forms has no list call, so they are found as
 * Drive files of the form type.
 */
class GoogleFormsOptions extends HttpOptionsSource
{
    use ListsDriveFiles;

    private const string FORM_MIME_TYPE = 'application/vnd.google-apps.form';

    public function sources(): array
    {
        return ['google_forms.forms'];
    }

    protected function appName(): string
    {
        return 'Google Forms';
    }

    public function load(string $source, NodeOptionsQuery $query): NodeOptionsPage
    {
        return $this->driveFiles($query, self::FORM_MIME_TYPE);
    }
}
