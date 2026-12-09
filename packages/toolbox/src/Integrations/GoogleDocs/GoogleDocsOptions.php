<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDocs;

use Agent1o1\Toolbox\Integrations\Concerns\ListsDriveFiles;
use Agent1o1\Toolbox\Nodes\Options\HttpOptionsSource;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsPage;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsQuery;

/**
 * Google Docs documents, newest first.
 */
class GoogleDocsOptions extends HttpOptionsSource
{
    use ListsDriveFiles;

    private const string DOCUMENT_MIME_TYPE = 'application/vnd.google-apps.document';

    public function sources(): array
    {
        return ['google_docs.documents'];
    }

    protected function appName(): string
    {
        return 'Google Docs';
    }

    public function load(string $source, NodeOptionsQuery $query): NodeOptionsPage
    {
        return $this->driveFiles($query, self::DOCUMENT_MIME_TYPE);
    }
}
