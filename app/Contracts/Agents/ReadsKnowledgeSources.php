<?php

namespace App\Contracts\Agents;

use Agent1o1\Agents\Enums\KnowledgeSourceType;
use App\Services\Agents\Knowledge\Readers\KnowledgeReader;

/**
 * The reader for each kind of knowledge source. Most read through the app's
 * connected accounts (a mailbox, a drive, a repository), so the app provides
 * them.
 */
interface ReadsKnowledgeSources
{
    public function for(KnowledgeSourceType $type): KnowledgeReader;
}
