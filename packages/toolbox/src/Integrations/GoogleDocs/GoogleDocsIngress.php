<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDocs;

use Agent1o1\Toolbox\Integrations\Google\GoogleChannelIngress;

/**
 * Push channel notifications for Google Docs.
 */
class GoogleDocsIngress extends GoogleChannelIngress
{
    public function provider(): string
    {
        return 'google_docs';
    }
}
